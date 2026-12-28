<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use App\Enums\FulfillmentMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Claim extends Model
{
    use HasFactory;

    protected $fillable = [
        'food_listing_id', 'recipient_id', 'quantity_requested', 'fulfillment_method', 'note',
    ];

    protected function casts(): array
    {
        return [
            'status' => ClaimStatus::class,
            'fulfillment_method' => FulfillmentMethod::class,
            'priority_score' => 'float',
            'distance_km' => 'float',
            'decided_at' => 'datetime',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(FoodListing::class, 'food_listing_id')->withTrashed();
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function allocation(): HasOne
    {
        return $this->hasOne(Allocation::class);
    }

    public function isPending(): bool
    {
        return $this->status === ClaimStatus::Pending;
    }
}
