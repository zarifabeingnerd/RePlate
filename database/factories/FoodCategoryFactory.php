<?php

namespace Database\Factories;

use App\Models\FoodCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<FoodCategory> */
class FoodCategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucfirst($name), 'slug' => Str::slug($name), 'icon' => 'basket',
            'kg_per_serving' => 0.4, 'co2_per_kg' => 2.5, 'max_shelf_hours' => null, 'is_active' => true,
        ];
    }
}
