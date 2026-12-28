<?php

namespace Tests\Feature;

use App\Models\Allocation;
use App\Models\FoodListing;
use App\Models\FraudReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsReplateData;
use Tests\TestCase;

/** The mobile API, exercised with real bearer tokens. */
class ApiTest extends TestCase
{
    use BuildsReplateData, RefreshDatabase;

    private array $tokens = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    private function api(?User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $headers = [];
        if ($user) {
            $headers['Authorization'] = 'Bearer '.($this->tokens[$user->id] ??= $user->createToken('test')->plainTextToken);
        }
        $files = array_filter($data, fn ($v) => $v instanceof UploadedFile || (is_array($v) && reset($v) instanceof UploadedFile));

        return $files
            ? $this->withHeaders($headers)->post('/api/v1'.$uri, $data)
            : $this->json($method, '/api/v1'.$uri, $data, $headers);
    }

    private function donor(string $type = 'restaurant'): User
    {
        return User::factory()->donor($type)->at(23.7808, 90.4006)->create();
    }

    private function recipient(int $capacity = 50): User
    {
        return User::factory()->recipient($capacity)->at(23.79, 90.41)->create();
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'food_category_id' => $this->category('packaged-dry-goods')->id, 'title' => 'Rice boxes', 'quantity' => 40,
            'unit' => 'servings', 'storage_condition' => 'ambient', 'expires_at' => now()->addHours(5)->utc()->toIso8601ZuluString(),
            'pickup_address' => 'Gulshan, Dhaka', 'latitude' => 23.7808, 'longitude' => 90.4006,
        ], $overrides);
    }

    public function test_register_login_and_logout_with_tokens(): void
    {
        $res = $this->api(null, 'POST', '/auth/register', [
            'name' => 'Nadia', 'email' => 'nadia@example.com', 'phone' => '+8801711111111', 'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1', 'role' => 'donor', 'org_type' => 'restaurant', 'organization_name' => 'Nadia Kitchen',
            'address' => 'Banani', 'latitude' => 23.79, 'longitude' => 90.40,
        ])->assertCreated()->assertJsonPath('user.status', 'pending')->assertJsonPath('user.display_name', 'Nadia Kitchen');
        $this->assertStringNotContainsString('password', json_encode($res->json('user')));

        $token = $this->api(null, 'POST', '/auth/login', ['email' => 'nadia@example.com', 'password' => 'secret-pass-1'])->assertOk()->json('token');
        $auth = ['Authorization' => 'Bearer '.$token];
        $this->getJson('/api/v1/me', $auth)->assertOk()->assertJsonPath('data.email', 'nadia@example.com');
        // Waiting accounts can sign in but not use the donor area.
        $this->getJson('/api/v1/donor/home', $auth)->assertForbidden();
        $this->postJson('/api/v1/auth/logout', [], $auth)->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', $auth)->assertUnauthorized();
    }

    public function test_registration_cannot_create_an_administrator_or_mismatched_type(): void
    {
        $base = ['name' => 'X', 'email' => 'x@example.com', 'phone' => '+8801711111112', 'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1', 'address' => 'A', 'latitude' => 23.7, 'longitude' => 90.4];
        $this->api(null, 'POST', '/auth/register', $base + ['role' => 'admin'])->assertJsonValidationErrorFor('role');
        $this->api(null, 'POST', '/auth/register', $base + ['role' => 'donor', 'org_type' => 'shelter', 'organization_name' => 'S'])->assertJsonValidationErrorFor('org_type');
    }

    public function test_login_is_locked_after_repeated_failures(): void
    {
        $user = $this->donor();
        for ($i = 0; $i < 5; $i++) {
            $this->api(null, 'POST', '/auth/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->api(null, 'POST', '/auth/login', ['email' => $user->email, 'password' => 'password'])->assertUnprocessable();
    }

    public function test_every_private_route_needs_a_token(): void
    {
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/v1/') || preg_match('#v1/(meta|auth/(login|register|forgot-password))$#', $uri)) {
                continue;
            }
            $this->assertContains('auth:sanctum', $route->gatherMiddleware(), $uri);
        }
        $this->api(null, 'GET', '/donor/home')->assertUnauthorized();
        $this->get('/api/v1/me')->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
        // A web session is not accepted: the API has no CSRF protection, so tokens only.
        $this->actingAs($this->donor(), 'web')->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_roles_cannot_reach_each_others_endpoints(): void
    {
        $users = [
            'donor' => $this->donor(), 'recipient' => $this->recipient(),
            'rider' => User::factory()->rider()->create(), 'admin' => User::factory()->admin()->create(),
        ];
        $home = ['donor' => '/donor/home', 'recipient' => '/recipient/home', 'rider' => '/rider/home', 'admin' => '/admin/overview'];
        foreach ($users as $role => $user) {
            foreach ($home as $area => $uri) {
                $this->api($user, 'GET', $uri)->assertStatus($role === $area ? 200 : 403);
            }
        }
        $suspended = User::factory()->donor()->suspended()->create();
        $this->api($suspended, 'GET', '/donor/home')->assertForbidden();
    }

    public function test_password_change_signs_out_other_phones(): void
    {
        $user = $this->donor();
        $old = $user->createToken('other phone')->plainTextToken;
        $new = $this->api($user, 'PUT', '/auth/password', ['current_password' => 'password', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])
            ->assertOk()->json('token');
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$old])->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$new])->assertOk();
    }

    public function test_verification_upload_is_private_and_single(): void
    {
        Storage::fake('local');
        $user = User::factory()->donor()->pending()->create();
        $doc = fn () => ['document_type' => 'trade_license', 'document' => UploadedFile::fake()->create('l.pdf', 50, 'application/pdf')];
        $this->api($user, 'POST', '/account/verification', $doc())->assertCreated();
        $this->api($user, 'POST', '/account/verification', $doc())->assertUnprocessable();
        $this->api($user, 'POST', '/account/verification', ['document_type' => 'nid', 'document' => UploadedFile::fake()->create('x.php', 1)])->assertUnprocessable();

        $v = $user->verificationRequests()->first();
        $this->api($user, 'GET', "/admin/verifications/{$v->id}/document")->assertForbidden();
        $admin = User::factory()->admin()->create();
        $this->api($admin, 'GET', "/admin/verifications/{$v->id}/document")->assertOk();
        $this->api($admin, 'POST', "/admin/users/{$user->id}/approve")->assertOk();
        $this->assertTrue($user->fresh()->isActive());
    }

    public function test_listing_is_stored_with_images_and_in_local_time(): void
    {
        Storage::fake('public');
        $donor = $this->donor();
        $expires = now()->addHours(5)->startOfSecond();
        $id = $this->api($donor, 'POST', '/donor/listings', $this->form([
            'expires_at' => $expires->copy()->utc()->toIso8601ZuluString(), 'images' => [UploadedFile::fake()->image('a.jpg')], 'dietary_tags' => ['halal'],
        ]))->assertCreated()->assertJsonCount(1, 'data.images')->json('data.id');
        $this->assertTrue(FoodListing::find($id)->expires_at->equalTo($expires));

        $this->api($donor, 'GET', "/donor/listings/$id")->assertOk()->assertJsonStructure(['data' => ['claims', 'matches', 'events']]);
        $this->api($this->donor(), 'GET', "/donor/listings/$id")->assertForbidden();
        $this->api($this->donor(), 'PUT', "/donor/listings/$id", $this->form())->assertForbidden();
        $this->api($donor, 'PUT', "/donor/listings/$id", $this->form(['title' => 'Renamed']))->assertOk()->assertJsonPath('data.title', 'Renamed');
        $this->api($donor, 'POST', '/donor/listings', $this->form(['expires_at' => now()->subHour()->toIso8601String()]))->assertJsonValidationErrorFor('expires_at');
    }

    public function test_bulk_and_recurring(): void
    {
        $donor = $this->donor('grocery');
        $item = collect($this->form())->only('food_category_id', 'title', 'quantity', 'unit', 'storage_condition')->all();
        $this->api($donor, 'POST', '/donor/listings/bulk', $this->form(['items' => [$item, $item]]))->assertCreated();
        $this->assertSame(2, FoodListing::where('donor_id', $donor->id)->whereNotNull('batch_id')->count());

        $rd = $this->api($donor, 'POST', '/donor/recurring', $this->form(['frequency' => 'weekly', 'days_of_week' => [1, 3], 'publish_time' => '21:00', 'shelf_life_hours' => 4]))
            ->assertCreated()->json('data.id');
        $this->api($donor, 'POST', "/donor/recurring/$rd/toggle")->assertOk()->assertJsonPath('data.is_active', false);
        $this->api($this->donor(), 'DELETE', "/donor/recurring/$rd")->assertForbidden();
        $this->api($donor, 'DELETE', "/donor/recurring/$rd")->assertOk();
    }

    public function test_self_pickup_from_browse_to_rating(): void
    {
        $donor = $this->donor();
        $recipient = $this->recipient();
        $listing = $this->makeListing($donor);

        $this->api($recipient, 'GET', '/recipient/food?radius=5&sort=expiry')->assertOk()->assertJsonPath('data.0.id', $listing->id);
        $this->api($recipient, 'GET', "/recipient/food/{$listing->id}")->assertOk()->assertJsonPath('data.can_claim', true);
        $aid = $this->api($recipient, 'POST', "/recipient/food/{$listing->id}/claim", ['quantity' => 10, 'fulfillment_method' => 'self_pickup'])
            ->assertCreated()->json('data.allocation.id');
        $this->api($recipient, 'POST', "/recipient/food/{$listing->id}/claim", ['quantity' => 1])->assertUnprocessable();

        // The holder sees the code; the verifier and strangers do not.
        $code = $this->api($recipient, 'GET', "/allocations/$aid")->assertOk()->json('data.code.code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->api($donor, 'GET', "/allocations/$aid")->assertOk()->assertJsonPath('data.code', null)->assertJsonPath('data.can_confirm_pickup', true);
        $this->api($this->recipient(), 'GET', "/allocations/$aid")->assertForbidden();

        $wrong = $code === '000000' ? '111111' : '000000';
        $this->api($donor, 'POST', "/donor/handovers/$aid/confirm", ['code' => $wrong])->assertUnprocessable();
        $this->api($recipient, 'POST', "/donor/handovers/$aid/confirm", ['code' => $code])->assertForbidden();
        $this->api($donor, 'POST', "/donor/handovers/$aid/confirm", ['code' => $code])->assertOk();

        $this->api($recipient, 'POST', "/allocations/$aid/messages", ['body' => 'Thanks <b>!'])->assertCreated()->assertJsonPath('data.body', 'Thanks <b>!');
        $this->api($donor, 'GET', "/allocations/$aid/messages")->assertOk()->assertJsonCount(1, 'data');
        $this->api($recipient, 'POST', "/allocations/$aid/ratings", ['ratee_id' => $donor->id, 'score' => 5])->assertCreated();
        $this->api($recipient, 'POST', "/allocations/$aid/ratings", ['ratee_id' => $donor->id, 'score' => 5])->assertUnprocessable();

        $this->api($donor, 'GET', '/donor/impact')->assertOk()->assertJsonPath('data.stats.donations', 1);
        $cert = $this->api($donor, 'POST', '/donor/certificates', ['period_start' => now()->subMonth()->toDateString(), 'period_end' => now()->toDateString()])->assertCreated()->json('data.id');
        $this->api($donor, 'GET', "/donor/certificates/$cert/download")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->api($this->donor(), 'GET', "/donor/certificates/$cert/download")->assertForbidden();
        $this->assertNotNull($this->api($donor, 'GET', '/notifications')->assertOk()->json('data.0.target'));
    }

    public function test_expired_food_cannot_be_claimed(): void
    {
        $listing = $this->makeListing($this->donor());
        $listing->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->api($this->recipient(), 'POST', "/recipient/food/{$listing->id}/claim", ['quantity' => 1])->assertUnprocessable();
        $this->assertSame(0, Allocation::count());
    }

    public function test_rider_delivery_with_code_then_qr(): void
    {
        $donor = $this->donor();
        $recipient = $this->recipient();
        $rider = User::factory()->rider()->at(23.7808, 90.4006)->create();
        $allocation = $this->claim($this->makeListing($donor, ['needs_delivery' => true]), $recipient, 10)->allocation;
        $task = $allocation->deliveryTask;

        $home = $this->api($rider, 'GET', '/rider/home')->assertOk();
        $home->assertJsonPath('data.available.0.id', $task->id)->assertJsonPath('data.available.0.pickup.phone', null);
        $this->api($rider, 'POST', "/rider/tasks/{$task->id}/accept")->assertOk()->assertJsonPath('data.pickup.phone', $donor->phone);
        $other = User::factory()->rider()->at(23.7808, 90.4006)->create();
        $this->api($other, 'POST', "/rider/tasks/{$task->id}/accept")->assertForbidden();

        $code = $this->api($donor, 'GET', "/allocations/{$allocation->id}")->json('data.code.code');
        $this->api($rider, 'POST', "/rider/tasks/{$task->id}/pickup", ['code' => $code])->assertOk()->assertJsonPath('data.status', 'picked_up');

        $token = basename($this->api($recipient, 'GET', "/allocations/{$allocation->id}")->json('data.code.qr'));
        $this->api($donor, 'GET', "/handover/$token")->assertForbidden();
        $this->api($rider, 'GET', "/handover/$token")->assertOk()->assertJsonPath('data.purpose', 'rider_delivery');
        $this->api($rider, 'POST', "/handover/$token")->assertOk();
        $this->assertSame('completed', $allocation->fresh()->status->value);
        $this->api($rider, 'GET', '/rider/tasks/history')->assertOk()->assertJsonPath('data.0.status', 'delivered');
        $this->api($rider, 'POST', '/rider/availability', ['is_available' => false])->assertOk()->assertJsonPath('is_available', false);
    }

    public function test_profile_settings_and_account_deletion(): void
    {
        $user = $this->recipient();
        $this->api($user, 'PATCH', '/profile', ['name' => 'New Name', 'email' => $user->email, 'phone' => $user->phone, 'notify_sms' => true])
            ->assertOk()->assertJsonPath('data.name', 'New Name')->assertJsonPath('data.notify_sms', true);
        $this->api($user, 'PATCH', '/profile/settings', ['organization_name' => 'Hope', 'daily_capacity' => 75, 'people_served' => 80, 'can_self_pickup' => false])
            ->assertOk()->assertJsonPath('data.recipient.daily_capacity', 75)->assertJsonPath('data.organization.name', 'Hope');
        $this->api($user, 'DELETE', '/profile', ['password' => 'nope'])->assertUnprocessable();
        $this->api($user, 'DELETE', '/profile', ['password' => 'password'])->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_reports_and_admin_actions(): void
    {
        $admin = User::factory()->admin()->create();
        $donor = $this->donor();
        $recipient = $this->recipient();
        $allocation = $this->claim($this->makeListing($donor), $recipient, 5)->allocation;

        $this->api($recipient, 'POST', '/reports', ['reason' => 'food_safety', 'description' => 'It smelled bad on arrival.', 'allocation_id' => $allocation->id, 'reported_user_id' => $donor->id])->assertCreated();
        $report = FraudReport::first();
        $this->api($admin, 'GET', '/admin/reports')->assertOk()->assertJsonPath('data.0.id', $report->id);
        $this->api($admin, 'PATCH', "/admin/reports/{$report->id}", ['status' => 'resolved'])->assertUnprocessable();
        $this->api($admin, 'PATCH', "/admin/reports/{$report->id}", ['status' => 'resolved', 'resolution_notes' => 'Spoke to donor.'])->assertOk();
        $this->api($admin, 'GET', '/admin/deliveries')->assertOk()->assertJsonPath('data.0.id', $allocation->id);
        $this->api($admin, 'POST', "/admin/deliveries/{$allocation->id}/cancel", ['reason' => 'Unsafe'])->assertOk();
        $this->api($admin, 'GET', '/admin/listings?status=available')->assertOk();
        $this->api($admin, 'POST', '/admin/announcements', ['title' => 'Hi', 'body' => 'All', 'audience' => 'donor'])->assertCreated();
        $this->api($admin, 'GET', '/admin/announcements')->assertOk()->assertJsonPath('data.0.recipients', 1);
        $this->api($admin, 'GET', '/admin/users?role=donor')->assertOk()->assertJsonPath('data.0.id', $donor->id);
        $this->api($admin, 'GET', "/admin/users/{$donor->id}")->assertOk();
        $this->api($admin, 'POST', "/admin/users/{$donor->id}/suspend", ['reason' => 'Test'])->assertOk();
        $this->api($donor, 'GET', '/donor/home')->assertForbidden();
        $this->api($admin, 'POST', "/admin/users/{$donor->id}/reinstate")->assertOk();
        $this->api($admin, 'POST', "/admin/users/{$admin->id}/suspend", ['reason' => 'x'])->assertUnprocessable();
    }

    public function test_meta_lists_form_options(): void
    {
        $this->api(null, 'GET', '/meta')->assertOk()->assertJsonPath('data.otp_length', 6)->assertJsonStructure(['data' => ['categories', 'units', 'storage', 'vehicles', 'document_types']]);
    }

    public function test_opening_the_app_does_not_use_up_the_login_allowance(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->getJson('/api/v1/meta')->assertOk();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.com', 'password' => 'x', 'device_name' => 'test'])
            ->assertStatus(422);
    }
}
