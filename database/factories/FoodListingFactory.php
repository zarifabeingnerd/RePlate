<?php

namespace Database\Factories;

use App\Enums\ListingStatus;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Raw listings for tests. Prefer ListingService::create() when the
 * behaviour under test depends on derived fields or the claim window.
 *
 * @extends Factory<FoodListing>
 */
class FoodListingFactory extends Factory
{
    public function definition(): array
    {
        $qty = fake()->numberBetween(10, 60);

        return [
            'donor_id' => User::factory()->donor(),
            'food_category_id' => FoodCategory::factory(),
            'title' => fake()->randomElement(['Chicken biryani', 'Vegetable khichuri', 'Bread loaves', 'Fruit boxes']),
            'description' => fake()->sentence(),
            'quantity' => $qty,
            'quantity_remaining' => $qty,
            'unit' => 'servings',
            'estimated_weight_kg' => $qty * 0.4,
            'estimated_meals' => $qty,
            'storage_condition' => 'ambient',
            'prepared_at' => now()->subHour(),
            'expires_at' => now()->addHours(5),
            'claim_window_ends_at' => null,
            'needs_delivery' => false,
            'pickup_address' => fake()->streetAddress().', Dhaka',
            'latitude' => 23.7808,
            'longitude' => 90.4006,
            'status' => ListingStatus::Available,
        ];
    }

    public function inWindow(int $minutes = 10): static
    {
        return $this->state(fn () => ['claim_window_ends_at' => now()->addMinutes($minutes)]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subMinute()]);
    }
}
