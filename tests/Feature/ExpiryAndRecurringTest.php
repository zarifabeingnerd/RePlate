<?php

namespace Tests\Feature;

use App\Enums\AllocationStatus;
use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Enums\OtpPurpose;
use App\Models\FoodListing;
use App\Models\RecurringDonation;
use App\Models\User;
use App\Notifications\ListingExpired;
use App\Services\HandoverService;
use App\Services\RecurringDonationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsReplateData;
use Tests\TestCase;

class ExpiryAndRecurringTest extends TestCase
{
    use BuildsReplateData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_unclaimed_listing_expires_and_donor_is_notified(): void
    {
        Notification::fake();
        $listing = $this->makeListing();
        $this->travel(6)->hours();

        $this->artisan('replate:expire')->assertSuccessful();

        $this->assertSame(ListingStatus::Expired, $listing->fresh()->status);
        Notification::assertSentTo($listing->donor, ListingExpired::class);
        $this->assertSame(0, FoodListing::claimable()->count());
    }

    public function test_pending_claims_expire_with_their_listing(): void
    {
        $listing = $this->makeListing(overrides: ['expires_at' => now()->addHours(3)], window: true);
        $claim = $this->claim($listing, User::factory()->recipient()->create(), 5);
        $this->travel(4)->hours();

        $this->artisan('replate:expire');

        $this->assertSame(ClaimStatus::Expired, $claim->fresh()->status);
    }

    public function test_uncollected_allocation_fails_and_food_returns_if_still_safe(): void
    {
        $listing = $this->makeListing(overrides: ['quantity' => 20, 'expires_at' => now()->addHours(10)]);
        $allocation = $this->claim($listing, User::factory()->recipient()->create(), 20)->allocation;
        $this->travel(config('replate.allocation.pickup_window_minutes') + 1)->minutes();

        $this->artisan('replate:expire');

        $this->assertSame(AllocationStatus::Failed, $allocation->fresh()->status);
        $this->assertSame(20, $listing->fresh()->quantity_remaining);
        $this->assertTrue($listing->fresh()->isClaimable());
    }

    public function test_listing_with_completed_allocation_closes_as_completed_on_expiry(): void
    {
        $listing = $this->makeListing(overrides: ['quantity' => 20]);
        $allocation = $this->claim($listing, User::factory()->recipient()->create(), 10)->allocation;
        app(HandoverService::class)->confirmSelfPickup($allocation, $listing->donor, $this->codeFor($allocation, OtpPurpose::SelfPickup));
        $this->travel(6)->hours();

        $this->artisan('replate:expire');

        $this->assertSame(ListingStatus::Completed, $listing->fresh()->status);
    }

    public function test_claim_window_job_allocates_due_listings(): void
    {
        $listing = $this->makeListing(window: true);
        $claim = $this->claim($listing, User::factory()->recipient()->create(), 5);
        $this->travel(11)->minutes();

        $this->artisan('replate:allocate')->expectsOutputToContain('1')->assertSuccessful();

        $this->assertSame(ClaimStatus::Allocated, $claim->fresh()->status);
    }

    public function test_next_run_for_daily_and_weekly_schedules(): void
    {
        $service = app(RecurringDonationService::class);
        $daily = new RecurringDonation(['frequency' => 'daily', 'publish_time' => '21:00']);
        $weekly = new RecurringDonation(['frequency' => 'weekly', 'publish_time' => '09:30', 'days_of_week' => [1, 4]]); // Mon, Thu

        $wedNoon = Carbon::parse('2026-12-23 12:00'); // Wednesday
        $this->assertSame('2026-12-23 21:00', $service->nextRun($daily, $wedNoon)->format('Y-m-d H:i'));
        $this->assertSame('2026-12-24 09:30', $service->nextRun($weekly, $wedNoon)->format('Y-m-d H:i'));
        $this->assertSame('2026-12-28 09:30', $service->nextRun($weekly, Carbon::parse('2026-12-24 10:00'))->format('Y-m-d H:i'));
    }

    public function test_due_recurring_donation_publishes_listing_and_reschedules(): void
    {
        $donor = User::factory()->donor()->create();
        $this->actingAs($donor)->post(route('donor.recurring.store'), [
            'food_category_id' => $this->category('bakery-bread')->id, 'title' => 'Nightly bread', 'quantity' => 20,
            'unit' => 'items', 'storage_condition' => 'ambient', 'frequency' => 'daily',
            'publish_time' => now()->addMinutes(5)->format('H:i'), 'shelf_life_hours' => 12,
            'pickup_address' => 'Tejgaon', 'latitude' => 23.76, 'longitude' => 90.39,
        ])->assertRedirect(route('donor.recurring.index'));

        $rd = RecurringDonation::firstOrFail();
        $this->assertNotNull($rd->next_run_at);
        $this->travelTo($rd->next_run_at->copy()->addMinute());

        $this->artisan('replate:recurring')->assertSuccessful();

        $listing = $rd->listings()->first();
        $this->assertNotNull($listing);
        $this->assertSame('Nightly bread', $listing->title);
        $this->assertTrue($listing->expires_at->equalTo(now()->addHours(12)->startOfSecond()) || $listing->expires_at->diffInSeconds(now()->addHours(12)) < 2);
        $this->assertTrue($rd->fresh()->next_run_at->isFuture());
    }

    public function test_recurring_shelf_life_respects_food_safety(): void
    {
        $donor = User::factory()->donor()->create();
        $this->actingAs($donor)->post(route('donor.recurring.store'), [
            'food_category_id' => $this->category('cooked-meals')->id, 'title' => 'Curry', 'quantity' => 20,
            'unit' => 'servings', 'storage_condition' => 'ambient', 'frequency' => 'daily', 'publish_time' => '21:00',
            'shelf_life_hours' => 24, 'pickup_address' => 'X', 'latitude' => 23.76, 'longitude' => 90.39,
        ])->assertSessionHasErrors('shelf_life_hours');
    }
}
