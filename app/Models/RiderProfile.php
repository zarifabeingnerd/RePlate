<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiderProfile extends Model
{
    use HasFactory;

    public const VEHICLES = [
        'bicycle' => 'Bicycle',
        'motorbike' => 'Motorbike',
        'car' => 'Car',
        'van' => 'Van',
        'on_foot' => 'On foot',
    ];

    protected $fillable = [
        'user_id', 'vehicle_type', 'is_available', 'current_latitude',
        'current_longitude', 'location_updated_at', 'service_radius_km',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'current_latitude' => 'float',
            'current_longitude' => 'float',
            'location_updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
