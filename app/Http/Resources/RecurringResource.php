<?php

namespace App\Http\Resources;

use App\Models\RecurringDonation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RecurringDonation */
class RecurringResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'food_category_id' => $this->food_category_id,
            'category' => $this->category?->name,
            'quantity' => $this->quantity,
            'unit' => $this->unit->value,
            'storage_condition' => $this->storage_condition->value,
            'frequency' => $this->frequency->value,
            'days_of_week' => $this->days_of_week ?? [],
            'publish_time' => substr((string) $this->publish_time, 0, 5),
            'shelf_life_hours' => $this->shelf_life_hours,
            'needs_delivery' => $this->needs_delivery,
            'pickup_address' => $this->pickup_address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'is_active' => $this->is_active,
            'schedule' => $this->scheduleLabel(),
            'next_run_at' => $this->next_run_at?->toIso8601String(),
            'listings_count' => (int) ($this->listings_count ?? 0),
        ];
    }
}
