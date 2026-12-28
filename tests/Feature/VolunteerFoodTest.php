<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Enums\OtpPurpose;
use App\Models\FoodListing;
use App\Models\User;
use App\Services\ListingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsReplateData;
use Tests\TestCase;

/** Donors and volunteers read the same listings. */
class VolunteerFoodTest extends TestCase
{
    use BuildsReplateData, RefreshDatabase;

    private User $donor;

    private User $rider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
        $this->donor = User::factory()->donor()->at(23.7808, 90.4006)->create();
        $this->rider = User::factory()->rider()->at(23.7808, 90.4006)->create();
    }

    /** @return array<int, string> titles the app receives */
    private function apiFood(?User $rider = null): array
    {
        Sanctum::actingAs($rider ?? $this->rider);

        return collect($this->getJson('/api/v1/rider/home')->assertOk()->json('data.food'))->pluck('title')->all();
    }

    private function region(string $url): string
    {
        preg_match('/data-live-region="\s*(\w+)/', $this->actingAs($this->rider)->get($url)->assertOk()->getContent(), $m);

        return $m[1];
    }

    public function test_food_submitted_by_a_donor_is_shown_to_volunteers(): void
    {
        $before = $this->region(route('rider.dashboard'));

        $this->actingAs($this->donor)->post(route('donor.listings.store'), [
            ...$this->listingData($this->donor, ['title' => 'Fresh bread', 'pickup_address' => 'Road 11, Banani']),
            'prepared_at' => now()->subMinutes(10)->format('Y-m-d\TH:i'),
            'expires_at' => now()->addHours(5)->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();
        $this->assertSame(ListingStatus::Available, FoodListing::firstWhere('title', 'Fresh bread')->status);

        foreach (['rider.dashboard', 'rider.tasks.index'] as $page) {
            $this->actingAs($this->rider)->get(route($page))->assertOk()
                ->assertSee('Fresh bread')->assertSee('Road 11, Banani')->assertSee('40 of 40 servings left')->assertSee('Waiting for a recipient');
        }
        $this->assertNotSame($before, $this->region(route('rider.dashboard')));
        $this->assertSame(['Fresh bread'], $this->apiFood());
    }

    public function test_only_available_food_in_range_is_shown(): void
    {
        $this->makeListing($this->donor, ['title' => 'Open']);
        $this->makeListing($this->donor, ['title' => 'Expired'])->update(['expires_at' => now()->subMinute()]);
        app(ListingService::class)->cancel($this->makeListing($this->donor, ['title' => 'Cancelled']), $this->donor);
        $far = User::factory()->donor()->at(22.3569, 91.7832)->create();
        $this->makeListing($far, ['title' => 'Chattogram']);

        $this->assertSame(['Open'], $this->apiFood());
        $this->assertSame(['Chattogram'], $this->apiFood(User::factory()->rider()->at(22.3569, 91.7832)->create()));
    }

    public function test_food_moves_from_new_to_task_and_the_donor_sees_the_result(): void
    {
        $listing = $this->makeListing($this->donor, ['title' => 'Curd', 'needs_delivery' => true, 'quantity' => 20], window: true);
        $recipient = User::factory()->recipient()->at(23.79, 90.41)->create();
        $this->claim($listing, $recipient, 20);

        // Still being decided: visible, but not yet a task.
        $this->actingAs($this->rider)->get(route('rider.dashboard'))->assertSee('Curd')->assertSee('1 request being decided');

        $this->travel(11)->minutes();
        $this->artisan('replate:allocate')->assertSuccessful();
        $this->assertSame([], $this->apiFood());
        $task = $listing->allocations()->sole()->deliveryTask;
        $this->getJson('/api/v1/rider/home')->assertJsonPath('data.available.0.id', $task->id);

        $this->actingAs($this->rider)->post(route('rider.tasks.accept', $task));
        $this->actingAs($this->rider)->post(route('rider.tasks.pickup', $task), ['code' => $this->codeFor($task->allocation, OtpPurpose::RiderPickup)]);
        $this->actingAs($this->donor)->get(route('donor.listings.show', $listing))->assertOk()->assertSee('In transit');
        $this->actingAs($this->rider)->post(route('rider.tasks.deliver', $task), ['code' => $this->codeFor($task->allocation, OtpPurpose::RiderDelivery)]);

        $this->assertSame(ListingStatus::Completed, $listing->fresh()->status);
        $this->actingAs($this->donor)->get(route('donor.listings.show', $listing))->assertSee('Completed');
    }
}
