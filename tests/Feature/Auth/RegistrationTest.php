<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User', 'email' => 'test@example.com', 'phone' => '+8801711111111',
            'password' => 'password', 'password_confirmation' => 'password',
            'role' => 'donor', 'org_type' => 'restaurant', 'organization_name' => 'Test Kitchen',
            'address' => 'Gulshan, Dhaka', 'latitude' => 23.79, 'longitude' => 90.41,
        ], $overrides);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk()->assertSee('Join RePlate');
    }

    public function test_donor_registers_with_organization_and_starts_pending(): void
    {
        $this->post('/register', $this->payload())->assertRedirect(route('account.status'));

        $this->assertAuthenticated();
        $user = User::where('email', 'test@example.com')->first();
        $this->assertSame(UserRole::Donor, $user->role);
        $this->assertSame(UserStatus::Pending, $user->status);
        $this->assertSame('Test Kitchen', $user->organization->name);
        $this->assertNotNull($user->donorProfile);
    }

    public function test_recipient_registers_with_capacity(): void
    {
        $this->post('/register', $this->payload([
            'role' => 'recipient', 'org_type' => 'shelter', 'organization_name' => 'Shelter', 'daily_capacity' => 80,
        ]))->assertRedirect(route('account.status'));

        $this->assertSame(80, User::first()->recipientProfile->daily_capacity);
    }

    public function test_rider_registers_without_organization(): void
    {
        $this->post('/register', $this->payload(['role' => 'rider', 'org_type' => null, 'organization_name' => null, 'vehicle_type' => 'bicycle']))
            ->assertRedirect(route('account.status'));

        $user = User::first();
        $this->assertNull($user->organization);
        $this->assertSame('bicycle', $user->riderProfile->vehicle_type);
    }

    public function test_users_cannot_self_register_as_admin_or_with_mismatched_type(): void
    {
        $this->post('/register', $this->payload(['role' => 'admin']))->assertSessionHasErrors('role');
        $this->post('/register', $this->payload(['org_type' => 'shelter']))->assertSessionHasErrors('org_type');
        $this->assertGuest();
    }

    public function test_business_types_require_an_organization_name(): void
    {
        $this->post('/register', $this->payload(['organization_name' => '']))->assertSessionHasErrors('organization_name');
    }
}
