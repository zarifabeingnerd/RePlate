<?php

namespace App\Models;

use App\Enums\QuantityUnit;
use App\Enums\RecurrenceFrequency;
use App\Enums\StorageCondition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecurringDonation extends Model
{
    use HasFactory;

    protected $fillable = [
        'food_category_id', 'title', 'description', 'quantity', 'unit', 'storage_condition',
        'frequency', 'days_of_week', 'publish_time', 'shelf_life_hours', 'needs_delivery',
        'pickup_address', 'latitude', 'longitude', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'unit' => QuantityUnit::class,
            'storage_condition' => StorageCondition::class,
            'frequency' => RecurrenceFrequency::class,
            'days_of_week' => 'array',
            'needs_delivery' => 'boolean',
            'is_active' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'next_run_at' => 'datetime',
            'last_run_at' => 'datetime',
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FoodCategory::class, 'food_category_id');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(FoodListing::class);
    }

    public function scheduleLabel(): string
    {
        $time = substr((string) $this->publish_time, 0, 5);
        if ($this->frequency === RecurrenceFrequency::Daily) {
            return "Daily at {$time}";
        }
        $names = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        $days = collect($this->days_of_week ?? [])->sort()->map(fn ($d) => $names[$d] ?? '?')->implode(', ');

        return "Weekly ({$days}) at {$time}";
    }
}
