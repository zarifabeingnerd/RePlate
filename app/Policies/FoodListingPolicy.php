<?php

namespace App\Policies;

use App\Models\FoodListing;
use App\Models\User;

class FoodListingPolicy
{
    public function view(User $user, FoodListing $listing): bool
    {
        return $user->isAdmin()
            || $listing->donor_id === $user->id
            || $user->isRecipient()
            || $listing->claims()->where('recipient_id', $user->id)->exists();
    }

    public function update(User $user, FoodListing $listing): bool
    {
        return $listing->donor_id === $user->id && $user->isActive();
    }

    public function cancel(User $user, FoodListing $listing): bool
    {
        return $user->isAdmin() || ($listing->donor_id === $user->id && $user->isActive());
    }

    public function claim(User $user, FoodListing $listing): bool
    {
        return $user->isRecipient() && $user->isActive() && $listing->donor_id !== $user->id;
    }
}
