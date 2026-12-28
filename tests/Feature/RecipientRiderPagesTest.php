<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsReplateData;
use Tests\TestCase;

class RecipientRiderPagesTest extends TestCase
{
    use BuildsReplateData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_recipient_pages_render_and_filters_work(): void
    {
        $donor = User::factory()->donor()->at(23.7808, 90.4006)->create();
        $bread = $this->makeListing($donor, ['title' => 'Fresh bread', 'food_category_id' => $this->category('bakery-bread')->id, 'unit' => 'items', 'dietary_tags' => ['vegan']]);
        $rice = $this->makeListing($donor, ['title' => 'Rice boxes']);
        $recipient = User::factory()->recipient()->at(23.785, 90.405)->create();
        $allocation = $this->claim($rice, $recipient, 5)->allocation;
        $this->actingAs($recipient);

        foreach ([route('recipient.dashboard'), route('recipient.listings.index'), route('recipient.listings.index', ['view' => 'map']),
            route('recipient.listings.show', $bread), route('recipient.listings.show', $rice), route('recipient.claims.index'),
            route('allocations.show', $allocation)] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get(route('recipient.listings.index', ['q' => 'bread']))->assertSee('Fresh bread')->assertDontSee('Rice boxes');
        $this->getJson(route('recipient.listings.live', ['dietary' => 'vegan']))->assertOk()->assertJsonCount(1)->assertJsonPath('0.title', 'Fresh bread');
        $this->getJson(route('recipient.listings.live', ['dietary' => 'nonsense']))->assertUnprocessable();
    }

    public function test_rider_pages_render(): void
    {
        $donor = User::factory()->donor()->at(23.7808, 90.4006)->create();
        $listing = $this->makeListing($donor, ['needs_delivery' => true]);
        $task = $this->claim($listing, User::factory()->recipient()->create(), 5)->allocation->deliveryTask;
        $rider = User::factory()->rider()->at(23.7808, 90.4006)->create();
        $this->actingAs($rider);

        $this->get(route('rider.tasks.show', $task))->assertOk();
        app(DeliveryService::class)->accept($task, $rider);

        foreach ([route('rider.dashboard'), route('rider.tasks.index'), route('rider.tasks.history'), route('rider.rewards'),
            route('rider.tasks.show', $task), route('allocations.show', $task->allocation), route('profile.edit')] as $url) {
            $this->get($url)->assertOk();
        }

        // Another rider cannot view an accepted task that isn't theirs.
        $this->actingAs(User::factory()->rider()->create())->get(route('rider.tasks.show', $task))->assertForbidden();
    }

    public function test_shared_pages_render_for_every_role(): void
    {
        foreach (['donor', 'recipient', 'rider', 'admin'] as $role) {
            $user = User::factory()->{$role}()->create();
            $this->actingAs($user)->get(route('profile.edit'))->assertOk();
            $this->actingAs($user)->get(route('notifications.index'))->assertOk();
        }
        $this->actingAs(User::factory()->donor()->pending()->create())->get(route('account.status'))->assertOk();
        auth()->logout();
        foreach (['/', '/login', '/register', '/register?role=rider', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
