<?php

namespace App\Http\Resources;

use App\Models\FoodListing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FoodListing */
class ListingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => ['id' => $this->food_category_id, 'name' => $this->category?->name],
            'quantity' => $this->quantity,
            'quantity_remaining' => $this->quantity_remaining,
            'unit' => $this->unit->value,
            'meals_per_unit' => round($this->mealsPerUnit(), 2),
            'estimated_meals' => $this->estimated_meals,
            'estimated_weight_kg' => $this->estimated_weight_kg,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'storage_condition' => $this->storage_condition->value,
            'storage_label' => $this->storage_condition->label(),
            'dietary_tags' => $this->dietary_tags ?? [],
            'allergens' => $this->allergens,
            'prepared_at' => $this->prepared_at?->toIso8601String(),
            'expires_at' => $this->expires_at->toIso8601String(),
            'claim_window_ends_at' => $this->claim_window_ends_at?->toIso8601String(),
            'in_claim_window' => $this->inClaimWindow(),
            'is_claimable' => $this->isClaimable(),
            'needs_delivery' => $this->needs_delivery,
            'pickup_address' => $this->pickup_address,
            'pickup_instructions' => $this->pickup_instructions,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            // Paths, not absolute URLs: a phone reaches the server by another host name.
            'images' => $this->images->map(fn ($i) => '/storage/'.$i->path)->all(),
            'distance_km' => $this->distance_km !== null ? round((float) $this->distance_km, 1) : null,
            'donor' => ['id' => $this->donor_id, 'name' => $this->donor?->displayName()],
            'pending_claims' => (int) ($this->pending_claims_count ?? 0),
            'meals_saved' => (int) ($this->meals_saved ?? 0),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
