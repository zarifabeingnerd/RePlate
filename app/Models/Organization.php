<?php

namespace App\Models;

use App\Enums\OrganizationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Organization extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id', 'name', 'type', 'registration_number', 'phone', 'address',
        'latitude', 'longitude', 'description',
    ];

    protected function casts(): array
    {
        return [
            'type' => OrganizationType::class,
            'verified_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }
}
