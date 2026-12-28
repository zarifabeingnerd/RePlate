<?php

namespace App\Models;

use App\Enums\ListingStatus;
use App\Enums\QuantityUnit;
use App\Enums\StorageCondition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FoodListing extends Model
{
    use HasFactory, SoftDeletes;

    /** Statuses in which new claims are accepted. */
    public const CLAIMABLE = [ListingStatus::Available, ListingStatus::PartiallyAllocated];

    public const DIETARY_TAGS = [
        'halal' => 'Halal', 'vegetarian' => 'Vegetarian', 'vegan' => 'Vegan',
        'contains_nuts' => 'Contains nuts', 'dairy' => 'Contains dairy', 'spicy' => 'Spicy',
    ];

    protected $fillable = [
        'food_category_id', 'recurring_donation_id', 'batch_id', 'title', 'description',
        'quantity', 'unit', 'estimated_weight_kg', 'estimated_meals', 'storage_condition',
        'dietary_tags', 'allergens', 'prepared_at', 'expires_at', 'needs_delivery',
        'pickup_address', 'pickup_instructions', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'unit' => QuantityUnit::class,
            'storage_condition' => StorageCondition::class,
            'status' => ListingStatus::class,
            'dietary_tags' => 'array',
            'prepared_at' => 'datetime',
            'expires_at' => 'datetime',
            'claim_window_ends_at' => 'datetime',
            'allocated_at' => 'datetime',
            'needs_delivery' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'estimated_weight_kg' => 'float',
        ];
    }

    // ----- Relationships --------------------------------------------------

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FoodCategory::class, 'food_category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(FoodImage::class)->orderBy('position');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(Allocation::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(DonationEvent::class)->orderBy('id');
    }

    public function recurringDonation(): BelongsTo
    {
        return $this->belongsTo(RecurringDonation::class);
    }

    // ----- State helpers --------------------------------------------------

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /** Claimable = open status, not expired, has remaining quantity. */
    public function isClaimable(): bool
    {
        return in_array($this->status, self::CLAIMABLE, true)
            && ! $this->isExpired()
            && $this->quantity_remaining > 0;
    }

    public function inClaimWindow(): bool
    {
        return $this->claim_window_ends_at !== null && $this->claim_window_ends_at->isFuture();
    }

    public function weightPerUnit(): float
    {
        return $this->quantity > 0 ? $this->estimated_weight_kg / $this->quantity : 0.0;
    }

    public function mealsPerUnit(): float
    {
        return $this->quantity > 0 ? $this->estimated_meals / $this->quantity : 0.0;
    }

    public function coverUrl(): ?string
    {
        return $this->images->first()?->url();
    }

    // ----- Scopes ---------------------------------------------------------

    public function scopeClaimable(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(fn ($s) => $s->value, self::CLAIMABLE))
            ->where('expires_at', '>', now())
            ->where('quantity_remaining', '>', 0);
    }

    public function scopeStatus(Builder $query, ListingStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }

    /** Rough bounding-box prefilter; exact distance is computed in PHP. */
    public function scopeWithinBox(Builder $query, float $lat, float $lng, float $km): Builder
    {
        $dLat = $km / 111.0;
        $dLng = $km / (111.0 * max(cos(deg2rad($lat)), 0.01));

        return $query->whereBetween('latitude', [$lat - $dLat, $lat + $dLat])
            ->whereBetween('longitude', [$lng - $dLng, $lng + $dLng]);
    }
}
