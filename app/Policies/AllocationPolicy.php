<?php

namespace App\Policies;

use App\Models\Allocation;
use App\Models\User;

/**
 * Only the donor, recipient and assigned rider of a donation (and admins)
 * can see its details, handover codes and messages.
 */
class AllocationPolicy
{
    public function view(User $user, Allocation $allocation): bool
    {
        return $user->isAdmin() || $allocation->isParticipant($user);
    }

    public function message(User $user, Allocation $allocation): bool
    {
        return $allocation->isParticipant($user) && $user->isActive();
    }

    public function rate(User $user, Allocation $allocation): bool
    {
        return $allocation->isParticipant($user) && $allocation->status->value === 'completed';
    }

    public function confirmSelfPickup(User $user, Allocation $allocation): bool
    {
        return $allocation->listing->donor_id === $user->id && ! $allocation->isDelivery() && $allocation->isOpen();
    }
}
