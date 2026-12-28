<?php

namespace Tests\Feature;

use App\Enums\OtpPurpose;
use App\Models\Certificate;
use App\Models\User;
use App\Services\HandoverService;
use App\Services\ImpactService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsReplateData;
use Tests\TestCase;

class ImpactCertificateTest extends TestCase
{
    use BuildsReplateData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    private function completedDonation(User $donor, int $qty): void
    {
        $listing = $this->makeListing($donor, ['quantity' => $qty]);
        $allocation = $this->claim($listing, User::factory()->recipient(500)->create(), $qty)->allocation;
        app(HandoverService::class)->confirmSelfPickup($allocation, $donor, $this->codeFor($allocation, OtpPurpose::SelfPickup));
    }

    public function test_impact_totals_come_from_completed_allocations_only(): void
    {
        $donor = User::factory()->donor()->create();
        $this->completedDonation($donor, 20);
        $this->completedDonation($donor, 10);
        $this->claim($this->makeListing($donor), User::factory()->recipient()->create(), 5); // still open

        $stats = app(ImpactService::class)->forDonor($donor);
        $this->assertSame(2, $stats['donations']);
        $this->assertSame(30, $stats['meals']);
        $this->assertEqualsWithDelta(15.0, $stats['kg'], 0.01);
        $this->assertEqualsWithDelta(27.0, $stats['co2'], 0.01);
        $this->assertSame(1, $stats['pending_handovers']);

        $platform = app(ImpactService::class)->platform();
        $this->assertSame(30, $platform['meals']);
    }

    public function test_certificate_issue_download_and_public_verification(): void
    {
        $donor = User::factory()->donor()->create();
        $this->actingAs($donor)->post(route('donor.certificates.store'), [
            'period_start' => now()->subMonth()->toDateString(), 'period_end' => now()->toDateString(),
        ])->assertSessionHas('error'); // nothing to certify yet

        $this->completedDonation($donor, 25);
        $this->actingAs($donor)->post(route('donor.certificates.store'), [
            'period_start' => now()->subMonth()->toDateString(), 'period_end' => now()->toDateString(),
        ])->assertSessionHas('success');

        $certificate = Certificate::firstOrFail();
        $this->assertSame(25, $certificate->meals_saved);

        $this->actingAs($donor)->get(route('donor.certificates.download', $certificate))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs(User::factory()->donor()->create())->get(route('donor.certificates.download', $certificate))->assertForbidden();

        auth()->logout();
        $this->get(route('certificates.verify', $certificate->code))->assertOk()->assertSee('Valid RePlate impact certificate');
        $this->get(route('certificates.verify', 'RP-NOPE0000'))->assertOk()->assertSee('not found');
        $this->get('/')->assertOk()->assertSee('25'); // landing page live meals total
    }
}
