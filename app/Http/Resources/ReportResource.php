<?php

namespace App\Http\Resources;

use App\Models\FraudReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FraudReport */
class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reason' => $this->reason->value,
            'reason_label' => $this->reason->label(),
            'description' => $this->description,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'resolution_notes' => $this->resolution_notes,
            'reporter' => $this->whenLoaded('reporter', fn () => $this->reporter?->displayName()),
            'reported_user' => $this->whenLoaded('reportedUser', fn () => $this->reportedUser ? ['id' => $this->reported_user_id, 'name' => $this->reportedUser->displayName()] : null),
            'listing' => $this->whenLoaded('listing', fn () => $this->listing ? ['id' => $this->food_listing_id, 'title' => $this->listing->title] : null),
            'allocation_id' => $this->allocation_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
        ];
    }
}
