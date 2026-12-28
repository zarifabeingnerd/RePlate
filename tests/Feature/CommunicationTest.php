<?php

namespace Tests\Feature;

use App\Contracts\SmsGateway;
use App\Enums\OtpPurpose;
use App\Models\User;
use App\Notifications\NewMessage;
use App\Services\HandoverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsReplateData;
use Tests\TestCase;

class CommunicationTest extends TestCase
{
    use BuildsReplateData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_participants_can_message_and_outsiders_cannot(): void
    {
        Notification::fake();
        $listing = $this->makeListing();
        $recipient = User::factory()->recipient()->create();
        $allocation = $this->claim($listing, $recipient, 5)->allocation;

        $this->actingAs($recipient)->postJson(route('allocations.messages.store', $allocation), ['body' => 'Coming at 7pm'])
            ->assertCreated()->assertJsonPath('mine', true);
        Notification::assertSentTo($listing->donor, NewMessage::class);

        $this->actingAs($listing->donor)->getJson(route('live.messages', $allocation))
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.body', 'Coming at 7pm');

        $this->actingAs(User::factory()->recipient()->create())
            ->postJson(route('allocations.messages.store', $allocation), ['body' => 'hi'])->assertForbidden();
    }

    public function test_messages_are_escaped_in_json(): void
    {
        $listing = $this->makeListing();
        $recipient = User::factory()->recipient()->create();
        $allocation = $this->claim($listing, $recipient, 5)->allocation;

        $this->actingAs($recipient)->postJson(route('allocations.messages.store', $allocation), ['body' => '<script>x</script>'])
            ->assertJsonPath('body', '&lt;script&gt;x&lt;/script&gt;');
    }

    public function test_two_way_ratings_only_after_completion_and_once(): void
    {
        $listing = $this->makeListing();
        $recipient = User::factory()->recipient()->create();
        $allocation = $this->claim($listing, $recipient, 5)->allocation;

        $this->actingAs($recipient)->post(route('allocations.ratings.store', $allocation), ['ratee_id' => $listing->donor_id, 'score' => 5])
            ->assertForbidden();

        app(HandoverService::class)->confirmSelfPickup($allocation, $listing->donor, $this->codeFor($allocation, OtpPurpose::SelfPickup));

        $this->actingAs($recipient)->post(route('allocations.ratings.store', $allocation), ['ratee_id' => $listing->donor_id, 'score' => 5, 'comment' => 'Great']);
        $this->actingAs($listing->donor)->post(route('allocations.ratings.store', $allocation), ['ratee_id' => $recipient->id, 'score' => 4]);
        $this->actingAs($recipient)->post(route('allocations.ratings.store', $allocation), ['ratee_id' => $listing->donor_id, 'score' => 1])
            ->assertSessionHas('error');

        $this->assertSame(5.0, $listing->donor->averageRating());
        $this->assertSame(4.0, $recipient->averageRating());
    }

    public function test_fraud_report_submission(): void
    {
        $listing = $this->makeListing();
        $recipient = User::factory()->recipient()->create();
        $allocation = $this->claim($listing, $recipient, 5)->allocation;

        $this->actingAs($recipient)->get(route('reports.create', ['allocation' => $allocation->id]))->assertOk();
        $this->actingAs($recipient)->post(route('reports.store'), [
            'reason' => 'food_safety', 'description' => 'Food smelled spoiled at pickup.',
            'reported_user_id' => $listing->donor_id, 'allocation_id' => $allocation->id,
        ])->assertRedirect(route('reports.index'));

        $this->assertDatabaseHas('fraud_reports', ['reporter_id' => $recipient->id, 'reason' => 'food_safety', 'status' => 'open']);
        $this->actingAs($recipient)->post(route('reports.store'), ['reason' => 'other', 'description' => 'Reporting myself', 'reported_user_id' => $recipient->id])
            ->assertStatus(422);
    }

    public function test_notifications_feed_bell_and_sms_opt_in(): void
    {
        $sms = new class implements SmsGateway
        {
            public array $sent = [];

            public function send(string $to, string $message): void
            {
                $this->sent[] = [$to, $message];
            }
        };
        $this->app->instance(SmsGateway::class, $sms);
        $listing = $this->makeListing();
        $recipient = User::factory()->recipient()->create(['notify_sms' => true]);
        $allocation = $this->claim($listing, $recipient, 5)->allocation;

        $this->actingAs($recipient)->getJson(route('live.notifications'))->assertOk()->assertJsonPath('unread', 1);
        $id = $recipient->notifications()->first()->id;
        $this->actingAs($recipient)->get(route('notifications.open', $id))->assertRedirect(route('allocations.show', $allocation));
        $this->assertSame(0, $recipient->unreadNotifications()->count());
        $this->actingAs($recipient)->get(route('notifications.index'))->assertOk();

        // ClaimAllocated is SMS-worthy and the recipient opted in; the donor did not.
        $this->assertCount(1, $sms->sent);
        $this->assertSame($recipient->phone, $sms->sent[0][0]);
        $this->assertStringContainsString('Food allocated to you', $sms->sent[0][1]);
    }
}
