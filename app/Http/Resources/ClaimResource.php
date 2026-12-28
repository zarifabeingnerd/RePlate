<?php

namespace App\Http\Resources;

use App\Enums\AllocationStatus;
use App\Models\Claim;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Claim */
class ClaimResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $a = $this->allocation;

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'quantity' => $this->quantity_requested,
            'method_label' => $this->fulfillment_method?->label(),
            'note' => $this->note,
            'distance_km' => $this->distance_km,
            'priority_score' => $this->priority_score,
            'created_at' => $this->created_at?->toIso8601String(),
            'decided_at' => $this->decided_at?->toIso8601String(),
            'recipient' => $this->whenLoaded('recipient', fn () => ['id' => $this->recipient_id, 'name' => $this->recipient->displayName()]),
            'listing' => $this->whenLoaded('listing', fn () => new ListingResource($this->listing)),
            'allocation' => $a ? [
                'id' => $a->id,
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
                'quantity' => $a->quantity,
                'pickup_deadline' => $a->pickup_deadline?->toIso8601String(),
                'completed_at' => $a->completed_at?->toIso8601String(),
                'is_open' => $a->isOpen(),
            ] : null,
            'can_cancel' => $this->isPending() || ($a && in_array($a->status, [
                AllocationStatus::AwaitingPickup, AllocationStatus::AwaitingRider, AllocationStatus::RiderAssigned,
            ], true)),
        ];
    }
}
