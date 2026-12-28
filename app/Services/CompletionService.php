<?php

namespace App\Services;

use App\Enums\AllocationStatus;
use App\Enums\ListingStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Allocation;
use App\Models\FoodListing;
use App\Models\User;
use App\Notifications\DonationCompleted;
use Illuminate\Support\Facades\DB;

/**
 * Closes a successful handover: snapshots impact on the allocation,
 * closes the listing when nothing is left, and awards rewards.
 */
class CompletionService
{
    public function __construct(
        private RewardService $rewards,
        private DonationEventLogger $events,
    ) {}

    public function complete(Allocation $allocation, User $actor): Allocation
    {
        DB::transaction(function () use ($allocation, $actor) {
            $listing = FoodListing::withTrashed()->with('category')->whereKey($allocation->food_listing_id)->lockForUpdate()->firstOrFail();
            $allocation = Allocation::whereKey($allocation->id)->lockForUpdate()->firstOrFail();

            if (! $allocation->isOpen()) {
                throw new DomainRuleException('This allocation is already closed.');
            }

            $weight = round($allocation->quantity * $listing->weightPerUnit(), 2);
            $co2Factor = $listing->category->co2_per_kg ?: config('replate.impact.co2_per_kg');

            $allocation->fill([
                'status' => AllocationStatus::Completed,
                'completed_at' => now(),
                'picked_up_at' => $allocation->picked_up_at ?? now(),
                'meals_saved' => (int) round($allocation->quantity * $listing->mealsPerUnit()),
                'weight_kg' => $weight,
                'co2_kg' => round($weight * $co2Factor, 2),
            ])->save();

            $this->events->log($listing, 'completed', $actor, $allocation, [
                'meals' => $allocation->meals_saved, 'kg' => $weight, 'co2_kg' => $allocation->co2_kg,
            ]);

            $this->closeListingIfDone($listing);
        });

        $allocation->refresh()->load('listing.donor', 'recipient', 'deliveryTask.rider');

        if ($task = $allocation->deliveryTask) {
            $this->rewards->awardDelivery($task);
        }
        $this->rewards->evaluate($allocation->listing->donor);

        $allocation->listing->donor->notify(new DonationCompleted($allocation));
        $allocation->recipient->notify(new DonationCompleted($allocation));

        return $allocation;
    }

    /** A listing is completed once nothing remains open or claimable. */
    public function closeListingIfDone(FoodListing $listing): void
    {
        $hasOpen = $listing->allocations()->open()->exists();
        $stillClaimable = $listing->quantity_remaining > 0 && ! $listing->isExpired()
            && in_array($listing->status, FoodListing::CLAIMABLE, true);

        if ($hasOpen || $stillClaimable) {
            return;
        }

        if ($listing->allocations()->completed()->exists()) {
            $listing->status = ListingStatus::Completed;
        } elseif ($listing->isExpired()) {
            $listing->status = ListingStatus::Expired;
        } else {
            return;
        }
        $listing->save();
    }
}
