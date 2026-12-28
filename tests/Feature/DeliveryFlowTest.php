<?php

namespace Tests\Feature;

use App\Enums\AllocationStatus;
use App\Enums\OtpPurpose;
use App\Enums\TaskStatus;
use App\Exceptions\DomainRuleException;
use App\Models\DeliveryTask;
use App\Models\User;
use App\Notifications\NewDeliveryTask;
use App\Notifications\PickupConfirmed;
use App\Notifications\RiderAssigned;
use App\Services\DeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsReplateData;
use Tests\TestCase;

class DeliveryFlowTest extends TestCase
{
    use BuildsReplateData, RefreshDatabase;

    private User $rider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
        $this->rider = User::factory()->rider()->at(23.7808, 90.4006)->create();
    }

    private function deliveryTask(): DeliveryTask
    {
        $donor = User::factory()->donor()->at(23.7808, 90.4006)->create();
        $listing = $this->makeListing($donor, ['needs_delivery' => true, 'quantity' => 20]);
        $recipient = User::factory()->recipient()->at(23.79, 90.41)->create();

        return $this->claim($listing, $recipient, 20)->allocation->deliveryTask;
    }

    public function test_full_rider_flow_with_otp_and_rewards(): void
    {
        Notification::fake();
        $task = $this->deliveryTask();
        Notification::assertSentTo($this->rider, NewDeliveryTask::class);
        $this->assertNotNull($task->distance_km);

        $this->actingAs($this->rider)->get(route('rider.tasks.index'))->assertOk()->assertSee($task->allocation->listing->title);

        $this->actingAs($this->rider)->post(route('rider.tasks.accept', $task))->assertRedirect(route('rider.tasks.show', $task));
        $task->refresh();
        $this->assertSame(TaskStatus::Accepted, $task->status);
        $this->assertSame(AllocationStatus::RiderAssigned, $task->allocation->status);
        Notification::assertSentTo($task->allocation->recipient, RiderAssigned::class);

        // Delivery before pickup is not allowed.
        $this->actingAs($this->rider)->post(route('rider.tasks.deliver', $task), ['code' => $this->codeFor($task->allocation, OtpPurpose::RiderDelivery)])
            ->assertSessionHas('error');

        $this->actingAs($this->rider)->post(route('rider.tasks.pickup', $task), ['code' => $this->codeFor($task->allocation, OtpPurpose::RiderPickup)])
            ->assertSessionHas('success');
        $this->assertSame(AllocationStatus::InTransit, $task->allocation->fresh()->status);
        Notification::assertSentTo($task->allocation->recipient, PickupConfirmed::class);

        $this->actingAs($this->rider)->post(route('rider.tasks.deliver', $task), ['code' => $this->codeFor($task->allocation, OtpPurpose::RiderDelivery)])
            ->assertSessionHas('success');

        $task->refresh();
        $this->assertSame(TaskStatus::Delivered, $task->status);
        $this->assertSame(AllocationStatus::Completed, $task->allocation->status);
        $this->assertGreaterThanOrEqual(config('replate.rewards.points_per_delivery'), $task->points_awarded);
        $this->assertSame($task->points_awarded, $this->rider->riderProfile->fresh()->points);
        $this->assertTrue($this->rider->badges()->where('slug', 'first-delivery')->exists());
    }

    public function test_task_can_be_taken_only_once(): void
    {
        $task = $this->deliveryTask();
        $other = User::factory()->rider()->create();
        app(DeliveryService::class)->accept($task, $this->rider);

        $this->expectExceptionMessage('already been taken');
        app(DeliveryService::class)->accept($task, $other);
    }

    public function test_rider_active_task_limit(): void
    {
        $service = app(DeliveryService::class);
        for ($i = 0; $i < DeliveryService::MAX_ACTIVE_TASKS; $i++) {
            $service->accept($this->deliveryTask(), $this->rider);
        }

        $this->expectException(DomainRuleException::class);
        $service->accept($this->deliveryTask(), $this->rider);
    }

    public function test_declined_task_is_hidden_and_handed_back_task_reopens(): void
    {
        $service = app(DeliveryService::class);
        $task = $this->deliveryTask();

        $service->reject($task, $this->rider, 'Too far');
        $this->assertFalse($service->availableTasks($this->rider)->contains('id', $task->id));

        $second = User::factory()->rider()->at(23.7808, 90.4006)->create();
        $service->accept($task, $second);
        $service->reject($task->fresh(), $second, 'Bike broke down');

        $task->refresh();
        $this->assertSame(TaskStatus::Open, $task->status);
        $this->assertNull($task->rider_id);
        $this->assertSame(AllocationStatus::AwaitingRider, $task->allocation->status);
    }

    public function test_rider_cannot_act_on_someone_elses_task(): void
    {
        $task = $this->deliveryTask();
        app(DeliveryService::class)->accept($task, $this->rider);
        $intruder = User::factory()->rider()->create();

        $this->actingAs($intruder)
            ->post(route('rider.tasks.pickup', $task), ['code' => $this->codeFor($task->allocation, OtpPurpose::RiderPickup)])
            ->assertForbidden();
    }

    public function test_rider_out_of_range_does_not_see_task(): void
    {
        $task = $this->deliveryTask();
        $far = User::factory()->rider()->at(22.3569, 91.7832)->create(); // Chattogram

        $this->assertFalse(app(DeliveryService::class)->availableTasks($far)->contains('id', $task->id));
    }

    public function test_availability_toggle_saves_location(): void
    {
        $this->actingAs($this->rider)->post(route('rider.availability'), [
            'is_available' => 0, 'latitude' => 23.8, 'longitude' => 90.41,
        ])->assertSessionHas('success');

        $profile = $this->rider->riderProfile->fresh();
        $this->assertFalse($profile->is_available);
        $this->assertEqualsWithDelta(23.8, $profile->current_latitude, 0.0001);
    }
}
