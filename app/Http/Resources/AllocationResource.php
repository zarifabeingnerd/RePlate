<?php

namespace App\Http\Resources;

use App\Models\Allocation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Allocation */
class AllocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $task = $this->deliveryTask;
        // Phone numbers are only for the people taking part in this handover.
        $showPhones = $this->resource->isParticipant($request->user());

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'is_open' => $this->isOpen(),
            'method' => $this->fulfillment_method->value,
            'method_label' => $this->fulfillment_method->label(),
            'quantity' => $this->quantity,
            'unit' => $this->listing->unit->value,
            'pickup_deadline' => $this->pickup_deadline?->toIso8601String(),
            'picked_up_at' => $this->picked_up_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'meals_saved' => (int) $this->meals_saved,
            'weight_kg' => (float) $this->weight_kg,
            'co2_kg' => (float) $this->co2_kg,
            'listing' => (new ListingResource($this->listing))->toArray($request),
            'donor' => $this->party($this->listing->donor, $showPhones) + ['pickup_address' => $this->listing->pickup_address],
            'recipient' => $this->party($this->recipient, $showPhones),
            'rider' => $task?->rider ? $this->party($task->rider, $showPhones) : null,
            'task' => $task ? [
                'id' => $task->id,
                'status' => $task->status->value,
                'status_label' => $task->status->label(),
                'accepted_at' => $task->accepted_at?->toIso8601String(),
                'picked_up_at' => $task->picked_up_at?->toIso8601String(),
                'delivered_at' => $task->delivered_at?->toIso8601String(),
            ] : null,
        ];
    }

    private function party(User $user, bool $phone): array
    {
        return [
            'id' => $user->id,
            'name' => $user->displayName(),
            'role' => $user->role->value,
            'address' => $user->isRider() ? null : $user->address,
            'latitude' => $user->isRider() ? null : $user->latitude,
            'longitude' => $user->isRider() ? null : $user->longitude,
            'phone' => $phone ? $user->phone : null,
        ];
    }
}
