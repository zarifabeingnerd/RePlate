<?php

namespace App\Models;

use App\Enums\AllocationStatus;
use App\Enums\FulfillmentMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Allocation extends Model
{
    use HasFactory;

    /** Statuses that still need action (counted against capacity). */
    public const OPEN = [
        AllocationStatus::AwaitingPickup, AllocationStatus::AwaitingRider,
        AllocationStatus::RiderAssigned, AllocationStatus::InTransit,
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => AllocationStatus::class,
            'fulfillment_method' => FulfillmentMethod::class,
            'pickup_deadline' => 'datetime',
            'picked_up_at' => 'datetime',
            'completed_at' => 'datetime',
            'weight_kg' => 'float',
            'co2_kg' => 'float',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(FoodListing::class, 'food_listing_id')->withTrashed();
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function deliveryTask(): HasOne
    {
        return $this->hasOne(DeliveryTask::class);
    }

    public function otpCodes(): HasMany
    {
        return $this->hasMany(OtpCode::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    public function isDelivery(): bool
    {
        return $this->fulfillment_method === FulfillmentMethod::RiderDelivery;
    }

    public function donorId(): int
    {
        return (int) $this->listing->donor_id;
    }

    public function riderId(): ?int
    {
        return $this->deliveryTask?->rider_id;
    }

    /** User ids of everyone in this donation's conversation. */
    public function participantIds(): array
    {
        return array_values(array_filter([
            $this->donorId(), (int) $this->recipient_id, $this->riderId(),
        ]));
    }

    public function isParticipant(User $user): bool
    {
        return in_array($user->id, $this->participantIds(), true);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('allocations.status', AllocationStatus::Completed->value);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('allocations.status', array_map(fn ($s) => $s->value, self::OPEN));
    }
}
