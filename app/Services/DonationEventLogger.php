<?php

namespace App\Services;

use App\Models\Allocation;
use App\Models\DonationEvent;
use App\Models\FoodListing;
use App\Models\User;

/**
 * Writes the append-only donation/transaction history.
 */
class DonationEventLogger
{
    public function log(
        FoodListing $listing,
        string $event,
        ?User $actor = null,
        ?Allocation $allocation = null,
        array $meta = [],
    ): DonationEvent {
        return DonationEvent::create([
            'food_listing_id' => $listing->id,
            'allocation_id' => $allocation?->id,
            'actor_id' => $actor?->id,
            'event' => $event,
            'meta' => $meta ?: null,
        ]);
    }
}
