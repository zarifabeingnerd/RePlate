<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => '+8801'.fake()->unique()->numerify('#########'),
            'role' => UserRole::Donor,
            'status' => UserStatus::Active,
            'approved_at' => now(),
            // Around central Dhaka.
            'address' => fake()->streetAddress().', Dhaka',
            'latitude' => 23.7808 + fake()->randomFloat(4, -0.03, 0.03),
            'longitude' => 90.4006 + fake()->randomFloat(4, -0.03, 0.03),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => UserStatus::Pending, 'approved_at' => null]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => UserStatus::Suspended, 'status_reason' => 'Test suspension']);
    }

    public function at(float $lat, float $lng): static
    {
        return $this->state(fn () => ['latitude' => $lat, 'longitude' => $lng]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => UserRole::Admin]);
    }

    public function donor(string $type = 'restaurant'): static
    {
        return $this->state(fn () => ['role' => UserRole::Donor])
            ->afterCreating(function (User $user) use ($type) {
                $org = $type === 'household' ? null : $user->organization()->create([
                    'name' => fake()->company().' Kitchen', 'type' => $type,
                    'address' => $user->address, 'latitude' => $user->latitude, 'longitude' => $user->longitude,
                ]);
                $user->donorProfile()->create(['organization_id' => $org?->id, 'donor_type' => $type]);
            });
    }

    public function recipient(int $capacity = 50, int $priority = 3, string $type = 'ngo'): static
    {
        return $this->state(fn () => ['role' => UserRole::Recipient])
            ->afterCreating(function (User $user) use ($capacity, $priority, $type) {
                $org = $type === 'individual' ? null : $user->organization()->create([
                    'name' => fake()->lastName().' Community Shelter', 'type' => $type,
                    'address' => $user->address, 'latitude' => $user->latitude, 'longitude' => $user->longitude,
                ]);
                $profile = $user->recipientProfile()->create([
                    'organization_id' => $org?->id, 'recipient_type' => $type,
                    'daily_capacity' => $capacity, 'people_served' => $capacity,
                ]);
                $profile->forceFill(['priority_level' => $priority])->save();
            });
    }

    public function rider(bool $available = true): static
    {
        return $this->state(fn () => ['role' => UserRole::Rider])
            ->afterCreating(function (User $user) use ($available) {
                $user->riderProfile()->create([
                    'vehicle_type' => 'motorbike', 'is_available' => $available, 'service_radius_km' => 15,
                    'current_latitude' => $user->latitude, 'current_longitude' => $user->longitude,
                ]);
            });
    }
}
