<?php

namespace App\Services;

use App\Enums\AllocationStatus;
use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Enums\QuantityUnit;
use App\Exceptions\DomainRuleException;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\RecurringDonation;
use App\Models\User;
use App\Notifications\ListingCancelled;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Creates, updates and cancels food listings.
 */
class ListingService
{
    public function __construct(
        private DonationEventLogger $events,
        private MatchingService $matching,
        private AllocationService $allocation,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated listing fields
     * @param  UploadedFile[]  $images
     */
    public function create(
        User $donor,
        array $data,
        array $images = [],
        ?string $batchId = null,
        ?RecurringDonation $recurring = null,
        bool $notifyMatches = true,
    ): FoodListing {
        $listing = DB::transaction(function () use ($donor, $data, $images, $batchId, $recurring) {
            $listing = new FoodListing($data);
            $listing->donor_id = $donor->id;
            $listing->batch_id = $batchId;
            $listing->recurring_donation_id = $recurring?->id;
            $this->applyDerivedFields($listing);
            $listing->quantity_remaining = $listing->quantity;
            $listing->status = ListingStatus::Available;
            $listing->claim_window_ends_at = $this->claimWindowEnd($listing->expires_at);
            $listing->save();

            $this->storeImages($listing, $images);

            $this->events->log($listing, 'listed', $donor, meta: [
                'quantity' => $listing->quantity,
                'unit' => $listing->unit->value,
                'recurring' => (bool) $recurring,
                'bulk' => (bool) $batchId,
            ]);

            return $listing;
        });

        if ($notifyMatches) {
            $this->matching->notifyMatches($listing);
        }

        return $listing;
    }

    /**
     * Bulk donation: several items sharing pickup details, created atomically.
     *
     * @param  array<string, mixed>  $shared  pickup/location/expiry fields
     * @param  array<int, array<string, mixed>>  $items  per-item fields
     * @return Collection<int, FoodListing>
     */
    public function createBulk(User $donor, array $shared, array $items): Collection
    {
        $batchId = (string) Str::uuid();

        $listings = DB::transaction(fn () => collect($items)->map(
            fn (array $item) => $this->create($donor, array_merge($shared, $item), [], $batchId, notifyMatches: false)
        ));

        $listings->each(fn (FoodListing $l) => $this->matching->notifyMatches($l));

        return $listings;
    }

    /** Edit is allowed only before anything has been allocated. */
    public function update(FoodListing $listing, array $data, array $newImages = []): FoodListing
    {
        if ($listing->allocations()->exists()) {
            throw new DomainRuleException('This listing already has allocations and can no longer be edited.');
        }
        if (! in_array($listing->status, FoodListing::CLAIMABLE, true)) {
            throw new DomainRuleException('Only active listings can be edited.');
        }

        $max = config('replate.uploads.max_images_per_listing');
        if ($listing->images()->count() + count($newImages) > $max) {
            throw new DomainRuleException("A listing can have at most {$max} images.");
        }

        return DB::transaction(function () use ($listing, $data, $newImages) {
            $listing->fill($data);
            $this->applyDerivedFields($listing);
            $listing->quantity_remaining = $listing->quantity;
            $listing->save();
            $this->storeImages($listing, $newImages, $listing->images()->count());
            $this->events->log($listing, 'updated', $listing->donor);

            return $listing;
        });
    }

    /**
     * Cancel a listing (by its donor or an admin). Pending claims are
     * cancelled and allocations that were not yet picked up are released.
     */
    public function cancel(FoodListing $listing, User $actor, string $reason = 'Cancelled by donor'): void
    {
        if (in_array($listing->status, [ListingStatus::Completed, ListingStatus::Cancelled, ListingStatus::Expired], true)) {
            throw new DomainRuleException('This listing is already closed.');
        }

        $affected = DB::transaction(function () use ($listing, $actor, $reason) {
            $listing = FoodListing::whereKey($listing->id)->lockForUpdate()->firstOrFail();
            $recipients = collect();

            foreach ($listing->claims()->where('status', ClaimStatus::Pending->value)->get() as $claim) {
                $claim->status = ClaimStatus::Cancelled;
                $claim->decided_at = now();
                $claim->save();
                $recipients->push($claim->recipient);
            }

            foreach ($listing->allocations()->whereIn('status', [
                AllocationStatus::AwaitingPickup->value,
                AllocationStatus::AwaitingRider->value,
                AllocationStatus::RiderAssigned->value,
            ])->get() as $allocation) {
                $this->allocation->release($allocation, AllocationStatus::Cancelled, $reason, $actor, returnToPool: false);
            }

            $listing->status = ListingStatus::Cancelled;
            $listing->save();
            $this->events->log($listing, 'cancelled', $actor, meta: ['reason' => $reason]);

            return $recipients;
        });

        if ($affected->isNotEmpty()) {
            Notification::send($affected->unique('id'), new ListingCancelled($listing));
        }
    }

    /** Weight and meal estimates from quantity, unit and category. */
    public function applyDerivedFields(FoodListing $listing): void
    {
        $category = FoodCategory::findOrFail($listing->food_category_id);
        $kgPerServing = $category->kg_per_serving ?: config('replate.impact.kg_per_meal');
        $unit = $listing->unit instanceof QuantityUnit ? $listing->unit : QuantityUnit::from($listing->unit);
        $qty = (int) $listing->quantity;

        [$weight, $meals] = match ($unit) {
            QuantityUnit::Kg => [$qty, (int) floor($qty / $kgPerServing)],
            QuantityUnit::Servings, QuantityUnit::Items => [round($qty * $kgPerServing, 2), $qty],
        };

        $listing->estimated_weight_kg = $weight;
        $listing->estimated_meals = max($meals, 1);
    }

    /** Urgent food (expiring soon) skips the fair-distribution window. */
    public function claimWindowEnd(CarbonInterface $expiresAt): ?CarbonInterface
    {
        $urgentMinutes = config('replate.allocation.urgent_threshold_minutes');
        $windowMinutes = config('replate.allocation.claim_window_minutes');

        if ($windowMinutes <= 0 || now()->diffInMinutes($expiresAt, false) <= $urgentMinutes) {
            return null;
        }

        return now()->addMinutes($windowMinutes);
    }

    /** @param UploadedFile[] $images */
    private function storeImages(FoodListing $listing, array $images, int $offset = 0): void
    {
        foreach (array_values($images) as $i => $file) {
            $listing->images()->create([
                'path' => $file->store('listings/'.$listing->id, 'public'),
                'position' => $offset + $i,
            ]);
        }
    }
}
