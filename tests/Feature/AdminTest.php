<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Enums\UserStatus;
use App\Models\Announcement;
use App\Models\FoodCategory;
use App\Models\FraudReport;
use App\Models\User;
use App\Notifications\AccountStatusChanged;
use App\Notifications\AnnouncementPublished;
use App\Notifications\ReportUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsReplateData;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use BuildsReplateData, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_approve_verifies_user_organization_and_priority(): void
    {
        Notification::fake();
        $user = User::factory()->recipient()->pending()->create();
        $user->verificationRequests()->create(['document_type' => 'ngo_registration', 'document_path' => 'x.pdf']);

        $this->actingAs($this->admin)->post(route('admin.users.approve', $user), ['priority_level' => 5])->assertSessionHas('success');

        $user->refresh();
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertNotNull($user->organization->verified_at);
        $this->assertSame(5, $user->recipientProfile->priority_level);
        $this->assertSame('approved', $user->verificationRequests()->first()->status->value);
        Notification::assertSentTo($user, AccountStatusChanged::class);
    }

    public function test_reject_requires_reason_and_approve_refuses_suspended_users(): void
    {
        $user = User::factory()->donor()->pending()->create();
        $this->actingAs($this->admin)->post(route('admin.users.reject', $user), [])->assertSessionHasErrors('reason');
        $this->actingAs($this->admin)->post(route('admin.users.reject', $user), ['reason' => 'Blurry document']);
        $this->assertSame(UserStatus::Rejected, $user->fresh()->status);

        $suspended = User::factory()->donor()->suspended()->create();
        $this->actingAs($this->admin)->post(route('admin.users.approve', $suspended))->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('admin.users.reinstate', $suspended))->assertSessionHas('success');
        $this->assertSame(UserStatus::Active, $suspended->fresh()->status);
    }

    public function test_suspending_a_donor_withdraws_live_listings(): void
    {
        $listing = $this->makeListing();
        $this->actingAs($this->admin)->post(route('admin.users.suspend', $listing->donor), ['reason' => 'Food safety violations']);

        $this->assertSame(UserStatus::Suspended, $listing->donor->fresh()->status);
        $this->assertSame(ListingStatus::Cancelled, $listing->fresh()->status);
    }

    public function test_admins_cannot_be_suspended_or_have_role_changed(): void
    {
        $other = User::factory()->admin()->create();
        $this->actingAs($this->admin)->post(route('admin.users.suspend', $other), ['reason' => 'x'])->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('admin.users.role', $other), ['role' => 'donor'])->assertStatus(422);
    }

    public function test_role_change_creates_missing_profile(): void
    {
        $user = User::factory()->donor()->create();
        $this->actingAs($this->admin)->post(route('admin.users.role', $user), ['role' => 'rider'])->assertSessionHas('success');
        $this->assertTrue($user->fresh()->isRider());
        $this->assertNotNull($user->fresh()->riderProfile);
    }

    public function test_dispute_open_and_resolve_restores_status(): void
    {
        $listing = $this->makeListing();
        $this->actingAs($this->admin)->post(route('admin.listings.dispute', $listing), ['action' => 'open', 'note' => 'Report #1']);
        $this->assertSame(ListingStatus::Disputed, $listing->fresh()->status);
        $this->actingAs($this->admin)->post(route('admin.listings.dispute', $listing), ['action' => 'resolve']);
        $this->assertSame(ListingStatus::Available, $listing->fresh()->status);
    }

    public function test_category_crud_deactivates_used_categories(): void
    {
        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Frozen meals', 'icon' => 'snow', 'kg_per_serving' => 0.4, 'co2_per_kg' => 3, 'max_shelf_hours' => 720, 'is_active' => 1,
        ])->assertSessionHas('success');
        $category = FoodCategory::where('name', 'Frozen meals')->firstOrFail();

        $this->makeListing(overrides: ['food_category_id' => $category->id]);
        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category));
        $this->assertFalse($category->fresh()->is_active);
    }

    public function test_announcement_reaches_the_chosen_audience(): void
    {
        Notification::fake();
        $rider = User::factory()->rider()->create();
        $donor = User::factory()->donor()->create();

        $this->actingAs($this->admin)->post(route('admin.announcements.store'), [
            'title' => 'Iftar drive', 'body' => 'Please go online after sunset.', 'audience' => 'rider',
        ])->assertSessionHas('success');

        Notification::assertSentTo($rider, AnnouncementPublished::class);
        Notification::assertNotSentTo($donor, AnnouncementPublished::class);
        $this->assertSame(1, Announcement::first()->recipients_count);
    }

    public function test_report_resolution_notifies_reporter(): void
    {
        Notification::fake();
        $reporter = User::factory()->recipient()->create();
        $report = FraudReport::create(['reporter_id' => $reporter->id, 'reason' => 'no_show', 'description' => 'Donor was closed at pickup time.']);

        $this->actingAs($this->admin)->patch(route('admin.reports.update', $report), ['status' => 'resolved'])
            ->assertSessionHasErrors('resolution_notes');
        $this->actingAs($this->admin)->patch(route('admin.reports.update', $report), ['status' => 'resolved', 'resolution_notes' => 'Donor warned.']);

        $this->assertNotNull($report->fresh()->resolved_at);
        Notification::assertSentTo($reporter, ReportUpdated::class);
    }

    public function test_csv_exports_and_formula_injection_guard(): void
    {
        $this->makeListing(overrides: ['title' => '=HYPERLINK("evil")']);

        $csv = $this->actingAs($this->admin)->get(route('admin.exports', 'listings'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->actingAs($this->admin)->get(route('admin.exports', 'users'))->assertOk();
        $this->actingAs($this->admin)->get('/admin/exports/secrets')->assertNotFound();
    }

    public function test_admin_pages_render(): void
    {
        $listing = $this->makeListing();
        $allocation = $this->claim($listing, User::factory()->recipient()->create(), 5)->allocation;
        $report = FraudReport::create(['reporter_id' => $allocation->recipient_id, 'reason' => 'other', 'description' => 'Something happened here.']);
        $this->actingAs($this->admin);

        foreach ([
            route('admin.dashboard'), route('admin.analytics'), route('admin.users.index'), route('admin.users.show', $listing->donor),
            route('admin.users.show', $allocation->recipient), route('admin.verifications.index'), route('admin.listings.index'),
            route('admin.listings.show', $listing), route('admin.deliveries.index'), route('admin.reports.index'),
            route('admin.reports.show', $report), route('admin.categories.index'), route('admin.announcements.index'),
            route('allocations.show', $allocation),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_decision_pages_follow_the_account_status(): void
    {
        $user = User::factory()->recipient()->pending()->create();
        $user->verificationRequests()->create(['document_type' => 'nid', 'document_path' => 'x.pdf']);
        $this->actingAs($this->admin);

        foreach (['review', 'approve.form', 'reject.form', 'request-info'] as $page) {
            $this->get(route("admin.users.$page", $user))->assertOk()->assertSee($user->displayName());
        }
        $this->get(route('admin.users.suspend.form', $user))->assertRedirect(route('admin.users.show', $user));
        $this->get(route('admin.users.outcome', $user))->assertRedirect(route('admin.users.show', $user));

        $this->post(route('admin.users.approve', $user), ['notes' => 'Checked by phone'])->assertRedirect(route('admin.users.outcome', $user));
        $this->get(route('admin.users.outcome', $user))->assertOk()->assertSee('Account active')->assertSee('Checked by phone');
        $this->get(route('admin.users.approve.form', $user))->assertRedirect(route('admin.users.show', $user));

        $this->get(route('admin.users.suspend.form', $user))->assertOk();
        $this->post(route('admin.users.suspend', $user), ['reason' => 'Missed handovers'])->assertRedirect(route('admin.users.outcome', $user));
        $this->get(route('admin.users.outcome', $user))->assertOk()->assertSee('Account suspended')->assertSee('Missed handovers');
        $this->get(route('admin.users.suspend.form', $this->admin))->assertRedirect(route('admin.users.show', $this->admin));
    }

    public function test_admin_generates_and_downloads_csr_reports(): void
    {
        $listing = $this->makeListing();
        $donor = $listing->donor;
        $this->actingAs($this->admin);
        $period = ['donor' => $donor->id, 'from' => now()->subMonth()->toDateString(), 'to' => now()->toDateString()];

        $this->post(route('admin.csr.store'), $period)->assertSessionHas('error');
        $allocation = $this->claim($listing, User::factory()->recipient()->create(), 5)->allocation;
        $allocation->forceFill(['status' => 'completed', 'completed_at' => now(), 'meals_saved' => 5, 'weight_kg' => 2, 'co2_kg' => 5])->save();

        $this->post(route('admin.csr.store'), $period)->assertSessionHas('success');
        $report = $donor->certificates()->sole();
        $this->assertSame(5, (int) $report->meals_saved);
        $this->get(route('admin.csr.index', $period))->assertOk()->assertSee($report->code);
        $this->get(route('admin.csr.download', $report))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->post(route('admin.csr.store'), ['donor' => $this->admin->id] + $period)->assertSessionHasErrors('donor');
    }

    public function test_new_admin_pages_are_closed_to_everyone_else(): void
    {
        $target = User::factory()->donor()->pending()->create();
        $urls = [route('admin.csr.index')];
        foreach (['review', 'approve.form', 'reject.form', 'request-info', 'suspend.form', 'outcome'] as $page) {
            $urls[] = route("admin.users.$page", $target);
        }
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        foreach (['donor', 'recipient', 'rider'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create());
            foreach ($urls as $url) {
                $this->get($url)->assertForbidden();
            }
            $this->post(route('admin.csr.store'))->assertForbidden();
        }
    }

    public function test_admin_login_page_signs_in_and_keeps_roles_apart(): void
    {
        $this->get(route('admin.login'))->assertOk();
        $this->from(route('admin.login'))->post(route('login'), ['email' => $this->admin->email, 'password' => 'wrong'])->assertRedirect(route('admin.login'));
        $this->post(route('login'), ['email' => $this->admin->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($this->admin);
        $this->get(route('admin.login'))->assertRedirect();
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Welcome back');
    }
}
