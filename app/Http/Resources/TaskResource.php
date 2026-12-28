<?php

namespace App\Http\Resources;

use App\Models\DeliveryTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DeliveryTask */
class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $allocation = $this->allocation;
        $listing = $allocation->listing;
        $mine = $this->rider_id === $request->user()->id;

        return [
            'id' => $this->id,
            'allocation_id' => $allocation->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'mine' => $mine,
            'trip_km' => $this->distance_km !== null ? round($this->distance_km, 1) : null,
            'pickup_distance_km' => $this->pickup_distance_km !== null ? round((float) $this->pickup_distance_km, 1) : null,
            'points' => (int) $this->points_awarded,
            'quantity' => $allocation->quantity,
            'unit' => $listing->unit->value,
            'pickup_deadline' => $allocation->pickup_deadline?->toIso8601String(),
            'accepted_at' => $this->accepted_at?->toIso8601String(),
            'picked_up_at' => $this->picked_up_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'listing' => new ListingResource($listing),
            'pickup' => [
                'name' => $listing->donor->displayName(),
                'address' => $listing->pickup_address,
                'instructions' => $listing->pickup_instructions,
                'latitude' => $listing->latitude,
                'longitude' => $listing->longitude,
                'phone' => $mine ? $listing->donor->phone : null,
            ],
            'dropoff' => [
                'name' => $allocation->recipient->displayName(),
                'address' => $allocation->recipient->address,
                'latitude' => $allocation->recipient->latitude,
                'longitude' => $allocation->recipient->longitude,
                'phone' => $mine ? $allocation->recipient->phone : null,
            ],
        ];
    }
}
