<?php

namespace App\Services;

use App\Enums\AllocationStatus;
use App\Enums\ClaimStatus;
use App\Enums\FulfillmentMethod;
use App\Enums\ListingStatus;
use App\Enums\OtpPurpose;
use App\Enums\TaskStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Allocation;
use App\Models\Claim;
use App\Models\FoodListing;
use App\Models\User;
use App\Notifications\AllocationCancelled;
use App\Notifications\ClaimAllocated;
use App\Notifications\ClaimNotAllocated;
use App\Notifications\ListingAllocated;
use App\Notifications\NewClaimRequest;
use App\Support\Geo;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Claims and fair allocation.
 *
 * Flow:
 *  1. A recipient requests a quantity (one tap). The request is validated
 *     against expiry, remaining quantity, duplicate claims and the
 *     recipient's remaining daily capacity.
 *  2. If the listing is inside its claim window, the claim waits. When the
 *     window closes (scheduler) or the donor allocates early, all pending
 *     claims are ranked by priority score and allocated greedily, each
 *     capped by what is left and by the recipient's capacity.
 *  3. Outside the window (or for urgent food) a valid claim is allocated
 *     instantly.
 * All quantity changes happen under a row lock on the listing, so two
 * concurrent claims can never over-allocate.
 */
class AllocationService
{
    public function __construct(
        private MatchingService $matching,
        private OtpService $otp,
        private DeliveryService $delivery,
        private DonationEventLogger $events,
    ) {}

    public function requestClaim(
        FoodListing $listing,
        User $recipient,
        int $quantity,
        ?FulfillmentMethod $method = null,
        ?string $note = null,
    ): Claim {
        if (! $recipient->isRecipient() || ! $recipient->isActive()) {
            throw new DomainRuleException('Only verified, active recipients can claim food.');
        }
        $profile = $recipient->recipientProfile ?? throw new DomainRuleException('Complete your recipient profile first.');

        $method = $this->resolveMethod($listing, $profile->can_self_pickup, $method);

        $claim = DB::transaction(function () use ($listing, $recipient, $quantity, $method, $note) {
            /** @var FoodListing $listing */
            $listing = FoodListing::whereKey($listing->id)->lockForUpdate()->firstOrFail();

            if (! $listing->isClaimable()) {
                throw new DomainRuleException($listing->isExpired()
                    ? 'This food has expired and can no longer be claimed.'
                    : 'This listing is no longer available.');
            }
            // One claim per recipient per listing (even after cancelling) so
            // nobody can game the priority ranking by re-queuing.
            if (Claim::where('food_listing_id', $listing->id)->where('recipient_id', $recipient->id)->exists()) {
                throw new DomainRuleException('You have already claimed this listing. To keep distribution fair, each recipient can claim a listing only once.');
            }
            if ($quantity < 1 || $quantity > $listing->quantity_remaining) {
                throw new DomainRuleException("You can request between 1 and {$listing->quantity_remaining} {$listing->unit->value}.");
            }

            $remainingMeals = $this->matching->remainingCapacityMeals($recipient);
            $requestedMeals = (int) ceil($quantity * $listing->mealsPerUnit());
            if ($requestedMeals > $remainingMeals) {
                throw new DomainRuleException("This exceeds your remaining capacity for today ({$remainingMeals} meals).");
            }

            $claim = new Claim([
                'food_listing_id' => $listing->id,
                'recipient_id' => $recipient->id,
                'quantity_requested' => $quantity,
                'fulfillment_method' => $method,
                'note' => $note,
            ]);
            $claim->status = ClaimStatus::Pending;
            $claim->distance_km = Geo::distanceKm($listing->latitude, $listing->longitude, $recipient->latitude, $recipient->longitude);
            $claim->save();

            $this->events->log($listing, 'claim_requested', $recipient, meta: ['quantity' => $quantity, 'method' => $method->value]);

            if (! $listing->inClaimWindow()) {
                $this->allocateClaim($listing, $claim, $quantity);
            }

            return $claim;
        });

        if ($claim->isPending()) {
            $listing->donor->notify(new NewClaimRequest($claim));
        }

        return $claim->fresh(['allocation', 'listing']);
    }

    /** Close every claim window that has ended (called by the scheduler). */
    public function processDueListings(): int
    {
        $ids = FoodListing::query()
            ->whereIn('status', [ListingStatus::Available->value, ListingStatus::PartiallyAllocated->value])
            ->whereNotNull('claim_window_ends_at')
            ->where('claim_window_ends_at', '<=', now())
            ->whereNull('allocated_at')
            ->pluck('id');

        foreach ($ids as $id) {
            $this->processListing(FoodListing::findOrFail($id));
        }

        return $ids->count();
    }

    /**
     * Rank pending claims and allocate. Returns the allocations created.
     *
     * @return Collection<int, Allocation>
     */
    public function processListing(FoodListing $listing, ?User $actor = null): Collection
    {
        $notAllocated = collect();

        $allocations = DB::transaction(function () use ($listing, $actor, $notAllocated) {
            $listing = FoodListing::whereKey($listing->id)->lockForUpdate()->firstOrFail();
            $listing->claim_window_ends_at = null;
            $listing->allocated_at = now();
            $listing->save();

            $pending = $listing->claims()->where('status', ClaimStatus::Pending->value)
                ->with('recipient.recipientProfile')->orderBy('created_at')->orderBy('id')->get();

            if ($pending->isEmpty()) {
                return collect();
            }

            $ranked = $this->rankClaims($listing, $pending);
            $this->events->log($listing, 'window_closed', $actor, meta: [
                'claims' => $pending->count(),
                'ranking' => $ranked->map(fn (Claim $c) => ['claim' => $c->id, 'score' => $c->priority_score])->all(),
            ]);

            $created = collect();
            foreach ($ranked as $claim) {
                $expired = $listing->isExpired();
                $capacityUnits = $this->capacityInUnits($listing, $claim->recipient);
                $grant = min($claim->quantity_requested, $listing->quantity_remaining, $capacityUnits);

                if ($expired || $grant < 1) {
                    $claim->status = ClaimStatus::Rejected;
                    $claim->decided_at = now();
                    $claim->save();
                    $notAllocated->push([$claim, match (true) {
                        $expired => 'The food expired before allocation.',
                        $capacityUnits < 1 => 'You reached your daily capacity.',
                        default => 'Other recipients with higher priority received the available quantity.',
                    }]);

                    continue;
                }

                $created->push($this->allocateClaim($listing, $claim, $grant));
            }

            return $created;
        });

        foreach ($notAllocated as [$claim, $reason]) {
            $claim->recipient->notify(new ClaimNotAllocated($claim, $reason));
        }

        return $allocations;
    }

    /**
     * Grant quantity to a claim. Must run inside a transaction holding the
     * listing lock.
     */
    public function allocateClaim(FoodListing $listing, Claim $claim, int $quantity): Allocation
    {
        $isDelivery = $claim->fulfillment_method === FulfillmentMethod::RiderDelivery;

        $allocation = Allocation::create([
            'claim_id' => $claim->id,
            'food_listing_id' => $listing->id,
            'recipient_id' => $claim->recipient_id,
            'quantity' => $quantity,
            'fulfillment_method' => $claim->fulfillment_method,
            'status' => $isDelivery ? AllocationStatus::AwaitingRider : AllocationStatus::AwaitingPickup,
            'pickup_deadline' => $this->pickupDeadline($listing),
        ]);

        $claim->status = $quantity < $claim->quantity_requested ? ClaimStatus::PartiallyAllocated : ClaimStatus::Allocated;
        $claim->decided_at = now();
        $claim->save();

        $listing->quantity_remaining -= $quantity;
        $listing->status = $listing->quantity_remaining > 0 ? ListingStatus::PartiallyAllocated : ListingStatus::Allocated;
        $listing->save();

        $recipient = $claim->recipient;
        $donor = $listing->donor;
        if ($isDelivery) {
            $this->otp->issue($allocation, OtpPurpose::RiderPickup, $donor);
            $this->otp->issue($allocation, OtpPurpose::RiderDelivery, $recipient);
        } else {
            $this->otp->issue($allocation, OtpPurpose::SelfPickup, $recipient);
        }

        $this->events->log($listing, 'allocated', null, $allocation, [
            'recipient_id' => $recipient->id,
            'quantity' => $quantity,
            'score' => $claim->priority_score,
        ]);

        // Notifications and rider broadcast run after the transaction commits.
        DB::afterCommit(function () use ($allocation, $isDelivery) {
            $allocation->refresh();
            $allocation->recipient->notify(new ClaimAllocated($allocation));
            $allocation->listing->donor->notify(new ListingAllocated($allocation));
            if ($isDelivery) {
                $this->delivery->createTask($allocation);
            }
        });

        return $allocation;
    }

    /**
     * A recipient withdraws: a pending claim is cancelled; an allocation not
     * yet picked up is released back to the listing.
     */
    public function cancelClaim(Claim $claim, User $recipient): void
    {
        if ($claim->recipient_id !== $recipient->id) {
            throw new DomainRuleException('You can only cancel your own claims.');
        }

        if ($claim->isPending()) {
            $claim->status = ClaimStatus::Cancelled;
            $claim->decided_at = now();
            $claim->save();
            $this->events->log($claim->listing, 'claim_cancelled', $recipient);

            return;
        }

        $allocation = $claim->allocation;
        if (! $allocation || ! in_array($allocation->status, [
            AllocationStatus::AwaitingPickup, AllocationStatus::AwaitingRider, AllocationStatus::RiderAssigned,
        ], true)) {
            throw new DomainRuleException('This claim can no longer be cancelled.');
        }

        $this->release($allocation, AllocationStatus::Cancelled, 'Cancelled by recipient', $recipient);
        $claim->status = ClaimStatus::Cancelled;
        $claim->save();
    }

    /**
     * End an open allocation without completion (cancel / no-show) and,
     * if the food is still safe, return its quantity to the listing.
     */
    public function release(
        Allocation $allocation,
        AllocationStatus $status,
        string $reason,
        ?User $actor = null,
        bool $returnToPool = true,
    ): void {
        DB::transaction(function () use ($allocation, $status, $reason, $actor, $returnToPool) {
            $listing = FoodListing::withTrashed()->whereKey($allocation->food_listing_id)->lockForUpdate()->firstOrFail();
            $allocation = Allocation::whereKey($allocation->id)->lockForUpdate()->firstOrFail();
            if (! $allocation->isOpen()) {
                return;
            }

            $allocation->status = $status;
            $allocation->cancel_reason = $reason;
            $allocation->save();

            $allocation->otpCodes()->whereNull('used_at')->update(['expires_at' => now()]);

            if ($task = $allocation->deliveryTask) {
                if (! in_array($task->status, [TaskStatus::Delivered, TaskStatus::Cancelled], true)) {
                    $task->status = TaskStatus::Cancelled;
                    $task->save();
                }
            }

            if ($returnToPool && ! $listing->isExpired()
                && in_array($listing->status, [ListingStatus::Allocated, ListingStatus::PartiallyAllocated], true)) {
                $listing->quantity_remaining += $allocation->quantity;
                $listing->status = ListingStatus::PartiallyAllocated;
                if ($listing->quantity_remaining >= $listing->quantity) {
                    $listing->status = ListingStatus::Available;
                }
                $listing->save();
            }

            $this->events->log($listing, $status === AllocationStatus::Failed ? 'allocation_failed' : 'allocation_cancelled', $actor, $allocation, [
                'reason' => $reason,
                'returned_to_pool' => $returnToPool && ! $listing->isExpired(),
            ]);

            DB::afterCommit(function () use ($allocation, $actor) {
                $allocation->refresh();
                foreach ($allocation->participantIds() as $userId) {
                    if ($userId !== $actor?->id) {
                        User::find($userId)?->notify(new AllocationCancelled($allocation));
                    }
                }
            });
        });
    }

    /**
     * Score and sort pending claims (highest priority first).
     *
     * @param  Collection<int, Claim>  $pending  ordered by request time
     * @return Collection<int, Claim>
     */
    public function rankClaims(FoodListing $listing, Collection $pending): Collection
    {
        $lookback = now()->subDays(config('replate.allocation.fairness_lookback_days'));
        $received = $this->matching->mealsReceivedSince($pending->pluck('recipient_id')->all(), $lookback);
        $windowSeconds = max(config('replate.allocation.claim_window_minutes') * 60, 1);

        return $pending->values()->map(function (Claim $claim) use ($listing, $received, $windowSeconds) {
            $profile = $claim->recipient->recipientProfile;
            // Earlier within the window scores higher; near-simultaneous
            // requests score (almost) the same.
            $elapsed = max($listing->created_at->diffInSeconds($claim->created_at, false), 0);
            $claim->priority_score = round($this->matching->score(
                $profile?->priority_level ?? 1,
                $claim->distance_km ?? (float) config('replate.matching.radius_km'),
                $received[$claim->recipient_id] ?? 0,
                $profile?->daily_capacity ?? 1,
                1 - min($elapsed / $windowSeconds, 1),
            ), 3);
            $claim->save();

            return $claim;
        })->sortByDesc('priority_score')->values();
    }

    private function capacityInUnits(FoodListing $listing, User $recipient): int
    {
        $mealsLeft = $this->matching->remainingCapacityMeals($recipient);
        $perUnit = max($listing->mealsPerUnit(), 0.0001);

        return (int) floor($mealsLeft / $perUnit);
    }

    private function pickupDeadline(FoodListing $listing): CarbonInterface
    {
        $deadline = now()->addMinutes(config('replate.allocation.pickup_window_minutes'));

        return $deadline->greaterThan($listing->expires_at) ? $listing->expires_at->copy() : $deadline;
    }

    private function resolveMethod(FoodListing $listing, bool $canSelfPickup, ?FulfillmentMethod $requested): FulfillmentMethod
    {
        if ($listing->needs_delivery || ! $canSelfPickup) {
            return FulfillmentMethod::RiderDelivery;
        }

        return $requested ?? FulfillmentMethod::SelfPickup;
    }
}
