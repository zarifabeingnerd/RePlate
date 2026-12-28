<?php

namespace App\Services;

use App\Enums\AllocationStatus;
use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Allocation;
use App\Models\Claim;
use App\Models\FoodListing;
use App\Notifications\ListingExpired;
use Illuminate\Support\Facades\DB;

/**
 * Auto-expiry (run every minute by the scheduler):
 *  - claimable listings past expires_at stop accepting claims;
 *  - pending claims on them expire;
 *  - allocations not collected by their pickup deadline fail (no-show).
 */
class ExpiryService
{
    public function __construct(
        private AllocationService $allocation,
        private CompletionService $completion,
        private DonationEventLogger $events,
    ) {}

    /** @return array{listings: int, claims: int, allocations: int} */
    public function run(): array
    {
        return [
            'allocations' => $this->expireAllocations(),
            'listings' => $this->expireListings(),
            'claims' => $this->expireClaims(),
        ];
    }

    public function expireListings(): int
    {
        $listings = FoodListing::query()
            ->whereIn('status', [ListingStatus::Available->value, ListingStatus::PartiallyAllocated->value])
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($listings as $listing) {
            DB::transaction(function () use ($listing) {
                $listing = FoodListing::whereKey($listing->id)->lockForUpdate()->first();
                if (! $listing) {
                    return;
                }
                $hasAllocations = $listing->allocations()->exists();
                $listing->status = $hasAllocations ? ListingStatus::Allocated : ListingStatus::Expired;
                $listing->save();
                $this->events->log($listing, 'expired', meta: ['unclaimed' => $listing->quantity_remaining]);
                $this->completion->closeListingIfDone($listing);
            });

            if ($listing->quantity_remaining > 0) {
                $listing->donor->notify(new ListingExpired($listing->fresh()));
            }
        }

        return $listings->count();
    }

    public function expireClaims(): int
    {
        return Claim::query()
            ->where('status', ClaimStatus::Pending->value)
            ->whereHas('listing', fn ($q) => $q->where('expires_at', '<=', now())
                ->orWhereNotIn('status', [ListingStatus::Available->value, ListingStatus::PartiallyAllocated->value]))
            ->update(['status' => ClaimStatus::Expired->value, 'decided_at' => now()]);
    }

    public function expireAllocations(): int
    {
        $overdue = Allocation::query()
            ->whereIn('status', [
                AllocationStatus::AwaitingPickup->value,
                AllocationStatus::AwaitingRider->value,
                AllocationStatus::RiderAssigned->value,
            ])
            ->where('pickup_deadline', '<=', now())
            ->get();

        foreach ($overdue as $allocation) {
            $reason = match ($allocation->status) {
                AllocationStatus::AwaitingRider => 'No rider accepted the delivery before the deadline',
                AllocationStatus::RiderAssigned => 'The rider did not collect before the deadline',
                default => 'Food was not collected before the pickup deadline',
            };
            $this->allocation->release($allocation, AllocationStatus::Failed, $reason);
            $this->completion->closeListingIfDone($allocation->listing->fresh());
        }

        return $overdue->count();
    }
}
