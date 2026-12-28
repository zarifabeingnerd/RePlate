<?php

namespace Tests\Feature;

use App\Enums\AllocationStatus;
use App\Enums\ListingStatus;
use App\Enums\OtpPurpose;
use App\Exceptions\DomainRuleException;
use App\Models\User;
use App\Notifications\DonationCompleted;
use App\Services\HandoverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsReplateData;
use Tests\TestCase;

class HandoverTest extends TestCase
{
    use BuildsReplateData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    private function allocated(int $qty = 40): array
    {
        $listing = $this->makeListing(overrides: ['quantity' => $qty]);
        $recipient = User::factory()->recipient(100)->create();
        $allocation = $this->claim($listing, $recipient, $qty)->allocation;

        return [$listing, $recipient, $allocation];
    }

    public function test_correct_code_completes_donation_and_records_impact(): void
    {
        Notification::fake();
        [$listing, $recipient, $allocation] = $this->allocated(40);
        $code = $this->codeFor($allocation, OtpPurpose::SelfPickup);

        $this->actingAs($listing->donor)
            ->post(route('donor.handovers.confirm', $allocation), ['code' => $code])
            ->assertSessionHas('success');

        $allocation->refresh();
        $this->assertSame(AllocationStatus::Completed, $allocation->status);
        // packaged-dry-goods: 0.5 kg/serving, 1.8 kg CO2e/kg.
        $this->assertSame(40, $allocation->meals_saved);
        $this->assertEqualsWithDelta(20.0, $allocation->weight_kg, 0.01);
        $this->assertEqualsWithDelta(36.0, $allocation->co2_kg, 0.01);
        $this->assertSame(ListingStatus::Completed, $listing->fresh()->status);
        $this->assertNotNull($allocation->otpCodes()->first()->used_at);
        Notification::assertSentTo($recipient, DonationCompleted::class);
        $this->assertTrue($listing->donor->badges()->where('slug', 'first-donation')->exists());
    }

    public function test_wrong_code_counts_attempts_and_locks(): void
    {
        [$listing, , $allocation] = $this->allocated();
        $service = app(HandoverService::class);
        $real = $this->codeFor($allocation, OtpPurpose::SelfPickup);
        $wrong = $real === '000000' ? '111111' : '000000';

        for ($i = 1; $i <= config('replate.otp.max_attempts'); $i++) {
            try {
                $service->confirmSelfPickup($allocation->fresh(), $listing->donor, $wrong);
                $this->fail('Wrong code accepted');
            } catch (DomainRuleException) {
            }
        }

        $this->expectExceptionMessage('locked');
        $service->confirmSelfPickup($allocation->fresh(), $listing->donor, $real);
    }

    public function test_only_the_donor_can_confirm_a_self_pickup(): void
    {
        [, $recipient, $allocation] = $this->allocated();
        $other = User::factory()->donor()->create();

        $this->actingAs($other)
            ->post(route('donor.handovers.confirm', $allocation), ['code' => $this->codeFor($allocation, OtpPurpose::SelfPickup)])
            ->assertForbidden();
        $this->assertTrue($allocation->fresh()->isOpen());
    }

    public function test_expired_code_is_rejected(): void
    {
        [$listing, , $allocation] = $this->allocated();
        $code = $this->codeFor($allocation, OtpPurpose::SelfPickup);
        $this->travel(10)->hours();

        $this->expectExceptionMessage('expired');
        app(HandoverService::class)->confirmSelfPickup($allocation->fresh(), $listing->donor, $code);
    }

    public function test_scanning_qr_token_confirms_for_the_right_party_only(): void
    {
        [$listing, $recipient, $allocation] = $this->allocated();
        $token = $allocation->otpCodes()->first()->qr_token;

        // The holder (recipient) cannot confirm their own code.
        $this->actingAs($recipient)->get(route('handover.scan', $token))->assertOk()->assertSee('not the person');
        $this->actingAs($recipient)->post(route('handover.confirm', $token))->assertSessionHas('error');
        $this->assertTrue($allocation->fresh()->isOpen());

        $this->actingAs($listing->donor)->get(route('handover.scan', $token))->assertOk()->assertSee('Confirm handover');
        $this->actingAs($listing->donor)->post(route('handover.confirm', $token))->assertRedirect(route('allocations.show', $allocation));
        $this->assertSame(AllocationStatus::Completed, $allocation->fresh()->status);
    }

    public function test_holder_sees_code_and_qr_on_allocation_page_but_others_do_not(): void
    {
        [$listing, $recipient, $allocation] = $this->allocated();
        $code = $this->codeFor($allocation, OtpPurpose::SelfPickup);

        $this->actingAs($recipient)->get(route('allocations.show', $allocation))->assertOk()->assertSee($code)->assertSee('<svg', false);
        $this->actingAs($listing->donor)->get(route('allocations.show', $allocation))->assertOk()->assertDontSee('otp-code', false);
        $this->actingAs(User::factory()->recipient()->create())->get(route('allocations.show', $allocation))->assertForbidden();
    }
}
