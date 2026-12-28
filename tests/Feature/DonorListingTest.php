<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\FoodListing;
use App\Models\User;
use App\Notifications\ListingCancelled;
use App\Notifications\NewListingNearby;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsReplateData;
use Tests\TestCase;

class DonorListingTest extends TestCase
{
    use BuildsReplateData, RefreshDatabase;

    private User $donor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
        $this->donor = User::factory()->donor()->at(23.7808, 90.4006)->create();
    }

    private function form(array $overrides = []): array
    {
        $data = $this->listingData($this->donor, $overrides);
        $data['prepared_at'] = $data['prepared_at']->format('Y-m-d H:i');
        $data['expires_at'] = $data['expires_at']->format('Y-m-d H:i');

        return $data;
    }

    public function test_donor_creates_listing_with_images_and_nearby_recipients_are_notified(): void
    {
        Storage::fake('public');
        Notification::fake();
        $near = User::factory()->recipient()->at(23.785, 90.405)->create();
        $far = User::factory()->recipient()->at(22.35, 91.78)->create();

        $response = $this->actingAs($this->donor)->post(route('donor.listings.store'), $this->form([
            'quantity' => 30, 'dietary_tags' => ['halal'],
            'images' => [UploadedFile::fake()->image('food.jpg', 800, 600)],
        ]));

        $listing = FoodListing::firstOrFail();
        $response->assertRedirect(route('donor.listings.show', $listing));
        $this->assertSame(30, $listing->quantity_remaining);
        $this->assertSame(15.0, $listing->estimated_weight_kg); // 0.5 kg/serving
        $this->assertSame(['halal'], $listing->dietary_tags);
        $this->assertCount(1, $listing->images);
        Storage::disk('public')->assertExists($listing->images->first()->path);
        $this->assertDatabaseHas('donation_events', ['food_listing_id' => $listing->id, 'event' => 'listed']);
        Notification::assertSentTo($near, NewListingNearby::class);
        Notification::assertNotSentTo($far, NewListingNearby::class);
    }

    public function test_food_safety_validation(): void
    {
        $this->actingAs($this->donor);

        $this->post(route('donor.listings.store'), $this->form(['expires_at' => now()->addMinutes(5)]))
            ->assertSessionHasErrors('expires_at');
        // Cooked meals: max 6 hours from preparation.
        $this->post(route('donor.listings.store'), $this->form([
            'food_category_id' => $this->category('cooked-meals')->id,
            'prepared_at' => now()->subHours(2), 'expires_at' => now()->addHours(8),
        ]))->assertSessionHasErrors('expires_at');
        $this->post(route('donor.listings.store'), $this->form(['images' => [UploadedFile::fake()->create('x.exe', 10)]]))
            ->assertSessionHasErrors('images.0');
        $this->assertSame(0, FoodListing::count());
    }

    public function test_bulk_donation_creates_several_listings_in_one_batch(): void
    {
        Notification::fake();
        $shared = collect($this->form())->only(['prepared_at', 'expires_at', 'pickup_address', 'latitude', 'longitude'])->all();

        $this->actingAs($this->donor)->post(route('donor.listings.bulk.store'), $shared + [
            'items' => [
                ['food_category_id' => $this->category('bakery-bread')->id, 'title' => 'Bread', 'quantity' => 20, 'unit' => 'items', 'storage_condition' => 'ambient'],
                ['food_category_id' => $this->category('fruits-vegetables')->id, 'title' => 'Apples', 'quantity' => 10, 'unit' => 'kg', 'storage_condition' => 'ambient'],
            ],
        ])->assertRedirect(route('donor.listings.index'));

        $this->assertSame(2, FoodListing::count());
        $this->assertSame(1, FoodListing::distinct()->count('batch_id'));
    }

    public function test_listing_cannot_be_edited_after_allocation(): void
    {
        $listing = $this->makeListing($this->donor);
        $this->claim($listing, User::factory()->recipient()->create(), 5);

        $this->actingAs($this->donor)->put(route('donor.listings.update', $listing), $this->form(['title' => 'Changed']))
            ->assertSessionHas('error');
        $this->assertNotSame('Changed', $listing->fresh()->title);
    }

    public function test_cancelling_listing_cancels_claims_and_releases_allocations(): void
    {
        Notification::fake();
        $listing = $this->makeListing($this->donor, window: true);
        $waiting = User::factory()->recipient()->create();
        $claim = $this->claim($listing, $waiting, 5);

        $this->actingAs($this->donor)->post(route('donor.listings.cancel', $listing), ['reason' => 'Kitchen closed'])
            ->assertSessionHas('success');

        $this->assertSame(ListingStatus::Cancelled, $listing->fresh()->status);
        $this->assertSame(ClaimStatus::Cancelled, $claim->fresh()->status);
        Notification::assertSentTo($waiting, ListingCancelled::class);
    }

    public function test_donor_can_allocate_early_and_cannot_touch_others_listings(): void
    {
        $listing = $this->makeListing($this->donor, window: true);
        $claim = $this->claim($listing, User::factory()->recipient()->create(), 5);

        $this->actingAs($this->donor)->post(route('donor.listings.allocate', $listing))->assertSessionHas('success');
        $this->assertSame(ClaimStatus::Allocated, $claim->fresh()->status);

        $other = User::factory()->donor()->create();
        $this->actingAs($other)->get(route('donor.listings.show', $listing))->assertForbidden();
        $this->actingAs($other)->post(route('donor.listings.cancel', $listing))->assertForbidden();
    }

    public function test_donor_pages_render(): void
    {
        $listing = $this->makeListing($this->donor, window: true);
        $this->claim($listing, User::factory()->recipient()->create(), 5);
        $this->actingAs($this->donor);

        foreach ([
            route('donor.dashboard'), route('donor.listings.index'), route('donor.listings.create'),
            route('donor.listings.bulk'), route('donor.listings.show', $listing), route('donor.listings.edit', $listing),
            route('donor.recurring.index'), route('donor.recurring.create'), route('donor.handovers.index'), route('donor.impact'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
