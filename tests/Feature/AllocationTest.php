<?php

namespace Tests\Feature;

use App\Enums\AllocationStatus;
use App\Enums\ClaimStatus;
use App\Enums\FulfillmentMethod;
use App\Enums\ListingStatus;
use App\Exceptions\DomainRuleException;
use App\Models\User;
use App\Notifications\ClaimAllocated;
use App\Notifications\ClaimNotAllocated;
use App\Notifications\ListingAllocated;
use App\Notifications\NewClaimRequest;
use App\Services\AllocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsReplateData;
use Tests\TestCase;

class AllocationTest extends TestCase
{
    use BuildsReplateData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_claim_outside_window_is_allocated_instantly_with_pickup_code(): void
    {
        Notification::fake();
        $listing = $this->makeListing();
        $recipient = User::factory()->recipient(100)->create();

        $claim = $this->claim($listing, $recipient, 15);

        $this->assertSame(ClaimStatus::Allocated, $claim->status);
        $allocation = $claim->allocation;
        $this->assertSame(15, $allocation->quantity);
        $this->assertSame(AllocationStatus::AwaitingPickup, $allocation->status);
        $this->assertTrue($allocation->pickup_deadline->lessThanOrEqualTo($listing->expires_at));
        $this->assertDatabaseHas('otp_codes', ['allocation_id' => $allocation->id, 'purpose' => 'self_pickup', 'holder_id' => $recipient->id]);

        $listing->refresh();
        $this->assertSame(25, $listing->quantity_remaining);
        $this->assertSame(ListingStatus::PartiallyAllocated, $listing->status);

        Notification::assertSentTo($recipient, ClaimAllocated::class);
        Notification::assertSentTo($listing->donor, ListingAllocated::class);
    }

    public function test_claims_inside_window_wait_and_are_then_allocated_by_priority(): void
    {
        Notification::fake();
        $listing = $this->makeListing(overrides: ['quantity' => 30], window: true);
        $this->assertTrue($listing->inClaimWindow());

        // Lower-priority individual asks first; high-priority shelter asks later.
        [$lat, $lng] = [$listing->latitude, $listing->longitude];
        $individual = User::factory()->recipient(100, priority: 1, type: 'individual')->at($lat, $lng)->create();
        $shelter = User::factory()->recipient(100, priority: 5, type: 'shelter')->at($lat, $lng)->create();
        $first = $this->claim($listing, $individual, 30);
        $second = $this->claim($listing, $shelter, 20);

        $this->assertSame(ClaimStatus::Pending, $first->status);
        $this->assertSame(ClaimStatus::Pending, $second->status);
        $this->assertSame(30, $listing->fresh()->quantity_remaining);
        Notification::assertSentTo($listing->donor, NewClaimRequest::class);

        $this->travel(11)->minutes();
        $this->assertSame(1, app(AllocationService::class)->processDueListings());

        $this->assertSame(ClaimStatus::Allocated, $second->fresh()->status, 'Shelter wins priority and gets its full 20.');
        $this->assertSame(20, $second->fresh()->allocation->quantity);
        $this->assertSame(ClaimStatus::PartiallyAllocated, $first->fresh()->status, 'Individual gets the remaining 10.');
        $this->assertSame(10, $first->fresh()->allocation->quantity);
        $this->assertSame(0, $listing->fresh()->quantity_remaining);
        $this->assertSame(ListingStatus::Allocated, $listing->fresh()->status);
        $this->assertGreaterThan($first->fresh()->priority_score, $second->fresh()->priority_score);
    }

    public function test_lowest_priority_claim_is_rejected_when_food_runs_out(): void
    {
        Notification::fake();
        $listing = $this->makeListing(overrides: ['quantity' => 10], window: true);
        $a = User::factory()->recipient(100, priority: 5)->create();
        $b = User::factory()->recipient(100, priority: 1)->create();
        $this->claim($listing, $a, 10);
        $lose = $this->claim($listing, $b, 5);

        app(AllocationService::class)->processListing($listing);

        $this->assertSame(ClaimStatus::Rejected, $lose->fresh()->status);
        Notification::assertSentTo($b, ClaimNotAllocated::class);
    }

    public function test_fairness_favours_recipients_who_received_less_recently(): void
    {
        $donor = User::factory()->donor()->create();
        $fed = User::factory()->recipient(500, priority: 3)->at($donor->latitude, $donor->longitude)->create();
        $hungry = User::factory()->recipient(500, priority: 3)->at($donor->latitude, $donor->longitude)->create();

        // $fed already received 200 meals this week.
        $this->claim($this->makeListing($donor, ['quantity' => 200]), $fed, 200);

        $listing = $this->makeListing($donor, ['quantity' => 10], window: true);
        $fedClaim = $this->claim($listing, $fed, 10);
        $hungryClaim = $this->claim($listing, $hungry, 10);
        app(AllocationService::class)->processListing($listing);

        $this->assertSame(ClaimStatus::Allocated, $hungryClaim->fresh()->status);
        $this->assertSame(ClaimStatus::Rejected, $fedClaim->fresh()->status);
    }

    public function test_capacity_caps_requests_and_allocations(): void
    {
        $recipient = User::factory()->recipient(capacity: 10)->create();

        $this->expectException(DomainRuleException::class);
        $this->expectExceptionMessage('remaining capacity');
        $this->claim($this->makeListing(), $recipient, 15);
    }

    public function test_capacity_is_consumed_across_listings_the_same_day(): void
    {
        $recipient = User::factory()->recipient(capacity: 20)->create();
        $this->claim($this->makeListing(), $recipient, 15);

        $this->expectException(DomainRuleException::class);
        $this->claim($this->makeListing(), $recipient, 10);
    }

    public function test_duplicate_claims_are_refused(): void
    {
        $listing = $this->makeListing(window: true);
        $recipient = User::factory()->recipient()->create();
        $this->claim($listing, $recipient, 5);

        $this->expectExceptionMessage('already claimed');
        $this->claim($listing, $recipient, 5);
    }

    public function test_cannot_request_more_than_remaining_so_no_over_allocation(): void
    {
        $listing = $this->makeListing(overrides: ['quantity' => 20]);
        $this->claim($listing, User::factory()->recipient()->create(), 15);

        try {
            $this->claim($listing, User::factory()->recipient()->create(), 10);
            $this->fail('Over-allocation was allowed');
        } catch (DomainRuleException $e) {
            $this->assertStringContainsString('between 1 and 5', $e->getMessage());
        }
        $this->assertSame(5, $listing->fresh()->quantity_remaining);
        $this->assertSame(15, (int) $listing->allocations()->sum('quantity'));
    }

    public function test_expired_food_cannot_be_claimed(): void
    {
        $listing = $this->makeListing();
        $this->travel(6)->hours();

        $this->expectExceptionMessage('expired');
        $this->claim($listing, User::factory()->recipient()->create(), 5);
    }

    public function test_inactive_recipient_cannot_claim(): void
    {
        $this->expectException(DomainRuleException::class);
        $this->claim($this->makeListing(), User::factory()->recipient()->pending()->create(), 5);
    }

    public function test_delivery_listing_forces_rider_delivery_and_issues_two_codes(): void
    {
        Notification::fake();
        $listing = $this->makeListing(overrides: ['needs_delivery' => true]);
        $recipient = User::factory()->recipient()->create();

        $allocation = $this->claim($listing, $recipient, 5, FulfillmentMethod::SelfPickup)->allocation;

        $this->assertSame(FulfillmentMethod::RiderDelivery, $allocation->fulfillment_method);
        $this->assertSame(AllocationStatus::AwaitingRider, $allocation->status);
        $this->assertDatabaseHas('otp_codes', ['allocation_id' => $allocation->id, 'purpose' => 'rider_pickup', 'holder_id' => $listing->donor_id]);
        $this->assertDatabaseHas('otp_codes', ['allocation_id' => $allocation->id, 'purpose' => 'rider_delivery', 'holder_id' => $recipient->id]);
        $this->assertDatabaseHas('delivery_tasks', ['allocation_id' => $allocation->id, 'status' => 'open']);
    }

    public function test_cancelling_an_allocation_returns_food_to_the_pool(): void
    {
        $listing = $this->makeListing(overrides: ['quantity' => 20]);
        $recipient = User::factory()->recipient()->create();
        $claim = $this->claim($listing, $recipient, 20);
        $this->assertSame(ListingStatus::Allocated, $listing->fresh()->status);

        app(AllocationService::class)->cancelClaim($claim->fresh(), $recipient);

        $this->assertSame(AllocationStatus::Cancelled, $claim->allocation->fresh()->status);
        $this->assertSame(20, $listing->fresh()->quantity_remaining);
        $this->assertSame(ListingStatus::Available, $listing->fresh()->status);
    }

    public function test_recipient_can_claim_through_http_and_is_redirected_to_allocation(): void
    {
        $listing = $this->makeListing();
        $recipient = User::factory()->recipient()->create();

        $response = $this->actingAs($recipient)->post(route('recipient.claims.store', $listing), ['quantity' => 5]);

        $claim = $recipient->claims()->first();
        $response->assertRedirect(route('allocations.show', $claim->allocation));
    }

    public function test_http_claim_errors_are_shown_as_flash_messages(): void
    {
        $listing = $this->makeListing();
        $recipient = User::factory()->recipient(capacity: 2)->create();

        $this->actingAs($recipient)->from(route('recipient.listings.show', $listing))
            ->post(route('recipient.claims.store', $listing), ['quantity' => 30])
            ->assertRedirect(route('recipient.listings.show', $listing))
            ->assertSessionHas('error');
    }
}
