<?php

namespace App\Services;

use App\Enums\AllocationStatus;
use App\Enums\ClaimStatus;
use App\Enums\OtpPurpose;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Exceptions\DomainRuleException;
use App\Models\Allocation;
use App\Models\DeliveryTask;
use App\Models\FoodListing;
use App\Models\TaskRejection;
use App\Models\User;
use App\Notifications\NewDeliveryTask;
use App\Notifications\PickupConfirmed;
use App\Notifications\RiderAssigned;
use App\Support\Geo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rider pickup & delivery workflow:
 * open → accepted → picked_up (rider verifies donor's code)
 *      → delivered (rider verifies recipient's code) → allocation completed.
 */
class DeliveryService
{
    public const MAX_ACTIVE_TASKS = 3;

    public function __construct(
        private OtpService $otp,
        private CompletionService $completion,
        private DonationEventLogger $events,
        private MatchingService $matching,
    ) {}

    public function createTask(Allocation $allocation): DeliveryTask
    {
        $allocation->loadMissing('listing', 'recipient');
        $task = DeliveryTask::firstOrCreate(
            ['allocation_id' => $allocation->id],
            [
                'status' => TaskStatus::Open,
                'distance_km' => Geo::distanceKm(
                    $allocation->listing->latitude, $allocation->listing->longitude,
                    $allocation->recipient->latitude, $allocation->recipient->longitude,
                ),
            ],
        );

        $this->notifyNearbyRiders($task);

        return $task;
    }

    /** @return Collection<int, DeliveryTask> open tasks the rider can take */
    public function availableTasks(User $rider): Collection
    {
        [$lat, $lng, $radius] = $this->serviceArea($rider);

        return DeliveryTask::query()
            ->where('status', TaskStatus::Open->value)
            ->whereDoesntHave('rejections', fn ($q) => $q->where('rider_id', $rider->id))
            ->whereHas('allocation', fn ($q) => $q->where('status', AllocationStatus::AwaitingRider->value))
            ->with(['allocation.listing.donor.organization', 'allocation.recipient.organization', 'allocation.listing.category'])
            ->get()
            ->each(fn (DeliveryTask $t) => $t->pickup_distance_km = Geo::distanceKm(
                $lat, $lng, $t->allocation->listing->latitude, $t->allocation->listing->longitude,
            ))
            ->filter(fn (DeliveryTask $t) => $t->pickup_distance_km === null || $t->pickup_distance_km <= $radius)
            ->sortBy(fn (DeliveryTask $t) => [$t->allocation->pickup_deadline?->timestamp, $t->pickup_distance_km])
            ->values();
    }

    /**
     * Food donors currently offer in the rider's area: the same claimable
     * listings recipients browse. A rider can take it only once a recipient
     * has been allocated a share by delivery, which opens a task.
     *
     * @return Collection<int, FoodListing> newest first
     */
    public function nearbyFood(User $rider): Collection
    {
        [$lat, $lng, $radius] = $this->serviceArea($rider);

        return $this->matching->nearbyListings($lat, $lng, $radius, ['sort' => 'newest'])
            ->loadCount(['claims as pending_claims_count' => fn ($q) => $q->where('status', ClaimStatus::Pending->value)]);
    }

    /** @return array{0: ?float, 1: ?float, 2: float} latitude, longitude, radius in km */
    private function serviceArea(User $rider): array
    {
        $profile = $rider->riderProfile;

        return [
            $profile?->current_latitude ?? $rider->latitude,
            $profile?->current_longitude ?? $rider->longitude,
            (float) ($profile?->service_radius_km ?: config('replate.matching.rider_radius_km')),
        ];
    }

    public function accept(DeliveryTask $task, User $rider): DeliveryTask
    {
        $this->assertActiveRider($rider);

        $task = DB::transaction(function () use ($task, $rider) {
            $task = DeliveryTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            if ($task->status !== TaskStatus::Open || $task->rider_id !== null) {
                throw new DomainRuleException('This task has already been taken.');
            }
            if ($task->allocation->pickup_deadline?->isPast()) {
                throw new DomainRuleException('The pickup deadline for this task has passed.');
            }
            $active = DeliveryTask::where('rider_id', $rider->id)
                ->whereIn('status', [TaskStatus::Accepted->value, TaskStatus::PickedUp->value])->count();
            if ($active >= self::MAX_ACTIVE_TASKS) {
                throw new DomainRuleException('You already have '.self::MAX_ACTIVE_TASKS.' active tasks. Complete one first.');
            }

            $task->rider_id = $rider->id;
            $task->status = TaskStatus::Accepted;
            $task->accepted_at = now();
            $task->save();

            $task->allocation->update(['status' => AllocationStatus::RiderAssigned]);
            $this->events->log($task->allocation->listing, 'rider_assigned', $rider, $task->allocation);

            return $task;
        });

        $task->load('rider', 'allocation.listing.donor', 'allocation.recipient');
        $task->allocation->listing->donor->notify(new RiderAssigned($task));
        $task->allocation->recipient->notify(new RiderAssigned($task));

        return $task;
    }

    /** Decline an open task, or hand back an accepted one before pickup. */
    public function reject(DeliveryTask $task, User $rider, ?string $reason = null): void
    {
        DB::transaction(function () use ($task, $rider, $reason) {
            $task = DeliveryTask::whereKey($task->id)->lockForUpdate()->firstOrFail();

            if ($task->rider_id === $rider->id) {
                if ($task->status !== TaskStatus::Accepted) {
                    throw new DomainRuleException('Food already picked up — the task must be completed.');
                }
                $task->rider_id = null;
                $task->status = TaskStatus::Open;
                $task->accepted_at = null;
                $task->save();
                $task->allocation->update(['status' => AllocationStatus::AwaitingRider]);
                $this->events->log($task->allocation->listing, 'rider_released', $rider, $task->allocation, ['reason' => $reason]);
            } elseif ($task->status !== TaskStatus::Open) {
                throw new DomainRuleException('This task is not open.');
            }

            TaskRejection::firstOrCreate(
                ['delivery_task_id' => $task->id, 'rider_id' => $rider->id],
                ['reason' => $reason],
            );
        });

        $task->refresh();
        if ($task->status === TaskStatus::Open) {
            $this->notifyNearbyRiders($task, exclude: $rider->id);
        }
    }

    /** Rider collects food from the donor (code held by donor, or its QR). */
    public function confirmPickup(DeliveryTask $task, User $rider, string $code): DeliveryTask
    {
        $this->assertAssigned($task, $rider, TaskStatus::Accepted);
        $this->otp->verify($task->allocation, OtpPurpose::RiderPickup, $code, $rider);

        DB::transaction(function () use ($task, $rider) {
            $task->update(['status' => TaskStatus::PickedUp, 'picked_up_at' => now()]);
            $task->allocation->update(['status' => AllocationStatus::InTransit, 'picked_up_at' => now()]);
            $this->events->log($task->allocation->listing, 'picked_up', $rider, $task->allocation);
        });

        $allocation = $task->allocation->fresh(['listing.donor', 'recipient']);
        $allocation->recipient->notify(new PickupConfirmed($allocation));
        $allocation->listing->donor->notify(new PickupConfirmed($allocation));

        return $task;
    }

    /** Rider hands food to the recipient (code held by recipient). */
    public function confirmDelivery(DeliveryTask $task, User $rider, string $code): DeliveryTask
    {
        $this->assertAssigned($task, $rider, TaskStatus::PickedUp);
        $this->otp->verify($task->allocation, OtpPurpose::RiderDelivery, $code, $rider);

        DB::transaction(function () use ($task) {
            $task->update(['status' => TaskStatus::Delivered, 'delivered_at' => now()]);
        });

        $this->completion->complete($task->allocation->fresh(), $rider);

        return $task->fresh();
    }

    private function notifyNearbyRiders(DeliveryTask $task, ?int $exclude = null): void
    {
        $task->loadMissing('allocation.listing', 'allocation.recipient');
        $listing = $task->allocation->listing;
        $rejected = $task->rejections()->pluck('rider_id')->all();

        User::query()->role(UserRole::Rider)->active()
            ->whereHas('riderProfile', fn ($q) => $q->where('is_available', true))
            ->with('riderProfile')
            ->get()
            ->reject(fn (User $r) => $r->id === $exclude || in_array($r->id, $rejected, true))
            ->filter(function (User $r) use ($listing) {
                $p = $r->riderProfile;
                $d = Geo::distanceKm($p->current_latitude ?? $r->latitude, $p->current_longitude ?? $r->longitude, $listing->latitude, $listing->longitude);

                return $d !== null && $d <= ($p->service_radius_km ?: config('replate.matching.rider_radius_km'));
            })
            ->each(fn (User $r) => $r->notify(new NewDeliveryTask($task)));
    }

    private function assertActiveRider(User $rider): void
    {
        if (! $rider->isRider() || ! $rider->isActive()) {
            throw new DomainRuleException('Only verified, active riders can take tasks.');
        }
    }

    private function assertAssigned(DeliveryTask $task, User $rider, TaskStatus $expected): void
    {
        if ($task->rider_id !== $rider->id) {
            throw new DomainRuleException('This task is not assigned to you.');
        }
        if ($task->status !== $expected) {
            throw new DomainRuleException('This step is not available for the task right now ('.$task->status->label().').');
        }
    }
}
