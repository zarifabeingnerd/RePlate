<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** The signed-in user's own account (also used by administrators). */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $org = $this->organization;
        $recipient = $this->isRecipient() ? $this->recipientProfile : null;
        $rider = $this->isRider() ? $this->riderProfile : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'display_name' => $this->displayName(),
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'notify_sms' => (bool) $this->notify_sms,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_reason' => $this->status_reason,
            'rating' => $this->averageRating(),
            'joined_at' => $this->created_at?->toIso8601String(),
            'organization' => $org ? [
                'name' => $org->name,
                'type' => $org->type->value,
                'type_label' => $org->type->label(),
                'registration_number' => $org->registration_number,
                'description' => $org->description,
                'verified' => $org->isVerified(),
            ] : null,
            'recipient' => $recipient ? [
                'type_label' => $recipient->recipient_type?->label(),
                'daily_capacity' => $recipient->daily_capacity,
                'people_served' => $recipient->people_served,
                'can_self_pickup' => $recipient->can_self_pickup,
                'priority_level' => $recipient->priority_level,
                'preferred_category_ids' => $recipient->preferred_category_ids ?? [],
            ] : null,
            'rider' => $rider ? [
                'vehicle_type' => $rider->vehicle_type,
                'service_radius_km' => $rider->service_radius_km,
                'is_available' => $rider->is_available,
                'points' => (int) $rider->points,
            ] : null,
        ];
    }
}
