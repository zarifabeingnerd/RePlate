<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public static function areas(): array
    {
        return [
            'donor' => ['donor', '/donor'],
            'recipient' => ['recipient', '/recipient'],
            'rider' => ['rider', '/rider'],
            'admin' => ['admin', '/admin'],
        ];
    }

    private function userFor(string $role, bool $pending = false): User
    {
        $factory = User::factory()->{$role}();

        return ($pending ? $factory->pending() : $factory)->create();
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach (self::areas() as [, $url]) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_each_role_reaches_only_its_own_area(): void
    {
        foreach (self::areas() as [$role]) {
            $user = $this->userFor($role);
            foreach (self::areas() as [$other, $url]) {
                $response = $this->actingAs($user)->get($url);
                $role === $other ? $response->assertOk() : $response->assertForbidden();
            }
        }
    }

    public function test_dashboard_redirects_to_role_home(): void
    {
        foreach (self::areas() as [$role, $url]) {
            $this->actingAs($this->userFor($role))->get('/dashboard')->assertRedirect($url);
        }
    }

    public function test_pending_and_suspended_users_are_held_at_account_status(): void
    {
        $pending = $this->userFor('donor', pending: true);
        $this->actingAs($pending)->get('/donor')->assertRedirect(route('account.status'));
        $this->actingAs($pending)->get('/dashboard')->assertRedirect(route('account.status'));
        $this->actingAs($pending)->get(route('account.status'))->assertOk();

        $suspended = User::factory()->recipient()->suspended()->create();
        $this->actingAs($suspended)->get('/recipient/food')->assertRedirect(route('account.status'));
    }

    public function test_admin_endpoints_reject_non_admins_on_write(): void
    {
        $donor = $this->userFor('donor');
        $victim = $this->userFor('recipient', pending: true);

        $this->actingAs($donor)->post(route('admin.users.approve', $victim))->assertForbidden();
        $this->assertSame('pending', $victim->fresh()->status->value);
    }

    public function test_pending_user_can_upload_verification_document_privately(): void
    {
        Storage::fake('local');
        $pending = $this->userFor('donor', pending: true);

        $this->actingAs($pending)->post(route('account.verification'), [
            'document_type' => 'trade_license',
            'document' => UploadedFile::fake()->create('licence.pdf', 200, 'application/pdf'),
        ])->assertSessionHas('success');

        $request = $pending->verificationRequests()->first();
        Storage::disk('local')->assertExists($request->document_path);

        // Only admins may stream the document.
        $this->actingAs($this->userFor('donor'))->get(route('admin.verifications.document', $request))->assertForbidden();
        $this->actingAs($this->userFor('admin'))->get(route('admin.verifications.document', $request))->assertOk();
    }
}
