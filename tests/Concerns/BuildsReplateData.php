<?php

namespace Tests\Concerns;

use App\Enums\FulfillmentMethod;
use App\Enums\OtpPurpose;
use App\Models\Allocation;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\User;
use App\Services\AllocationService;
use App\Services\ListingService;
use Database\Seeders\ReferenceDataSeeder;

/**
 * Helpers that build domain state through the real services.
 */
trait BuildsReplateData
{
    protected function seedReference(): void
    {
        $this->seed(ReferenceDataSeeder::class);
    }

    protected function category(string $slug = 'cooked-meals'): FoodCategory
    {
        return FoodCategory::where('slug', $slug)->first() ?? FoodCategory::factory()->create(['slug' => $slug, 'name' => ucfirst($slug)]);
    }

    protected function listingData(User $donor, array $overrides = []): array
    {
        return array_merge([
            'food_category_id' => $this->category('packaged-dry-goods')->id,
            'title' => 'Rice & dal boxes',
            'description' => 'Sealed boxes',
            'quantity' => 40,
            'unit' => 'servings',
            'storage_condition' => 'ambient',
            'prepared_at' => now()->subMinutes(10),
            'expires_at' => now()->addHours(5),
            'needs_delivery' => false,
            'pickup_address' => 'Gulshan, Dhaka',
            'latitude' => $donor->latitude,
            'longitude' => $donor->longitude,
        ], $overrides);
    }

    /** Listing created through ListingService (derived fields, window). */
    protected function makeListing(?User $donor = null, array $overrides = [], bool $window = false): FoodListing
    {
        config(['replate.allocation.claim_window_minutes' => $window ? 10 : 0]);
        $donor ??= User::factory()->donor()->create();

        return app(ListingService::class)->create($donor, $this->listingData($donor, $overrides), notifyMatches: false);
    }

    protected function claim(FoodListing $listing, User $recipient, int $qty, ?FulfillmentMethod $method = null)
    {
        return app(AllocationService::class)->requestClaim($listing, $recipient, $qty, $method);
    }

    protected function codeFor(Allocation $allocation, OtpPurpose $purpose): string
    {
        return (string) $allocation->otpCodes()->where('purpose', $purpose->value)->firstOrFail()->code;
    }
}
