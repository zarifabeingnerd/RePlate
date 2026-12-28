<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Models\FoodCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Categories (with impact factors and food-safety shelf life) and badges.
 * Safe to run in production: idempotent.
 */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        // [name, icon, kg per serving, kg CO2e per kg, max hours from preparation]
        $categories = [
            ['Cooked meals', 'egg-fried', 0.40, 2.5, 6],
            ['Rice & curry', 'cup-hot', 0.45, 2.7, 6],
            ['Bakery & bread', 'basket2', 0.15, 1.2, 48],
            ['Fruits & vegetables', 'apple', 0.30, 1.1, 72],
            ['Dairy', 'cup-straw', 0.25, 3.2, 24],
            ['Packaged & dry goods', 'box-seam', 0.50, 1.8, null],
            ['Sweets & desserts', 'cake2', 0.15, 2.0, 24],
            ['Beverages', 'cup', 0.33, 0.9, null],
        ];
        foreach ($categories as [$name, $icon, $kg, $co2, $hours]) {
            FoodCategory::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'icon' => $icon, 'kg_per_serving' => $kg, 'co2_per_kg' => $co2,
                'max_shelf_hours' => $hours, 'is_active' => true,
            ]);
        }

        $badges = [
            ['first-delivery', 'First Rescue Ride', 'Completed your first delivery.', 'bicycle', 'rider', 'deliveries', 1],
            ['ten-deliveries', 'Reliable Rider', 'Completed 10 deliveries.', 'lightning-charge', 'rider', 'deliveries', 10],
            ['fifty-deliveries', 'Rescue Hero', 'Completed 50 deliveries.', 'trophy', 'rider', 'deliveries', 50],
            ['road-warrior', 'Road Warrior', 'Delivered over 25 km in total.', 'signpost-split', 'rider', 'km', 25],
            ['first-donation', 'First Plate Saved', 'Completed your first donation.', 'heart', 'donor', 'donations', 1],
            ['ten-donations', 'Regular Giver', 'Completed 10 donations.', 'star', 'donor', 'donations', 10],
            ['hundred-meals', '100 Meals Saved', 'Your donations provided 100 meals.', 'award', 'donor', 'meals_donated', 100],
            ['five-hundred-meals', 'Hunger Fighter', 'Your donations provided 500 meals.', 'gem', 'donor', 'meals_donated', 500],
        ];
        foreach ($badges as [$slug, $name, $desc, $icon, $role, $metric, $threshold]) {
            Badge::updateOrCreate(['slug' => $slug], compact('name', 'icon', 'role', 'metric', 'threshold') + ['description' => $desc]);
        }
    }
}
