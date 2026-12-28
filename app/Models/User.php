<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'address', 'latitude', 'longitude', 'notify_sms',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'notify_sms' => 'boolean',
        ];
    }

    /** Mobile sessions end when the password changes or the account is removed. */
    protected static function booted(): void
    {
        static::updated(function (User $user) {
            if ($user->wasChanged('password')) {
                $user->tokens()->delete();
            }
        });
        static::deleted(fn (User $user) => $user->tokens()->delete());
    }

    // ----- Role helpers ---------------------------------------------------

    public function hasRole(UserRole|string ...$roles): bool
    {
        foreach ($roles as $role) {
            $value = $role instanceof UserRole ? $role : UserRole::from($role);
            if ($this->role === $value) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isDonor(): bool
    {
        return $this->role === UserRole::Donor;
    }

    public function isRecipient(): bool
    {
        return $this->role === UserRole::Recipient;
    }

    public function isRider(): bool
    {
        return $this->role === UserRole::Rider;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** Display name: organization name when the user represents one. */
    public function displayName(): string
    {
        return $this->organization?->name ?? $this->name;
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            UserRole::Admin => 'admin.dashboard',
            UserRole::Donor => 'donor.dashboard',
            UserRole::Recipient => 'recipient.dashboard',
            UserRole::Rider => 'rider.dashboard',
        };
    }

    public function averageRating(): ?float
    {
        $avg = $this->ratingsReceived()->avg('score');

        return $avg === null ? null : round((float) $avg, 1);
    }

    // ----- Relationships --------------------------------------------------

    public function organization(): HasOne
    {
        return $this->hasOne(Organization::class, 'owner_id');
    }

    public function donorProfile(): HasOne
    {
        return $this->hasOne(DonorProfile::class);
    }

    public function recipientProfile(): HasOne
    {
        return $this->hasOne(RecipientProfile::class);
    }

    public function riderProfile(): HasOne
    {
        return $this->hasOne(RiderProfile::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(FoodListing::class, 'donor_id');
    }

    public function recurringDonations(): HasMany
    {
        return $this->hasMany(RecurringDonation::class, 'donor_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class, 'recipient_id');
    }

    public function allocationsReceived(): HasMany
    {
        return $this->hasMany(Allocation::class, 'recipient_id');
    }

    public function deliveryTasks(): HasMany
    {
        return $this->hasMany(DeliveryTask::class, 'rider_id');
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class);
    }

    public function ratingsReceived(): HasMany
    {
        return $this->hasMany(Rating::class, 'ratee_id');
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class)->withPivot('awarded_at');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    // ----- Scopes ---------------------------------------------------------

    public function scopeRole(Builder $query, UserRole $role): Builder
    {
        return $query->where('role', $role->value);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', UserStatus::Active->value);
    }
}
