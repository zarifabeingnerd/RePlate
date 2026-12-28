<?php

namespace App\Policies;

use App\Enums\TaskStatus;
use App\Models\DeliveryTask;
use App\Models\User;

class DeliveryTaskPolicy
{
    /** Riders see open tasks and their own; admins see all. */
    public function view(User $user, DeliveryTask $task): bool
    {
        return $user->isAdmin()
            || ($user->isRider() && ($task->rider_id === $user->id || $task->status === TaskStatus::Open));
    }

    public function act(User $user, DeliveryTask $task): bool
    {
        return $user->isRider() && $user->isActive() && $task->rider_id === $user->id;
    }
}
