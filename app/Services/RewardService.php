<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Allocation;
use App\Models\Badge;
use App\Models\DeliveryTask;
use App\Models\User;
use App\Notifications\BadgeEarned;

/**
 * Points for riders and achievement badges for all roles.
 */
class RewardService
{
    public function awardDelivery(DeliveryTask $task): void
    {
        if ($task->points_awarded > 0 || ! $task->rider) {
            return;
        }

        $points = config('replate.rewards.points_per_delivery')
            + (int) round(($task->distance_km ?? 0) * config('replate.rewards.points_per_km'));

        $task->update(['points_awarded' => $points]);
        $task->rider->riderProfile?->increment('points', $points);

        $this->evaluate($task->rider);
    }

    /** Award every badge whose threshold the user has reached. */
    public function evaluate(User $user): void
    {
        $owned = $user->badges()->pluck('badges.id')->all();
        $badges = Badge::where('role', $user->role->value)->whereNotIn('id', $owned)->get();

        foreach ($badges as $badge) {
            if ($this->metric($user, $badge->metric) >= $badge->threshold) {
                $user->badges()->attach($badge->id, ['awarded_at' => now()]);
                $user->notify(new BadgeEarned($badge));
            }
        }
    }

    public function metric(User $user, string $metric): float
    {
        return match ($metric) {
            'deliveries' => DeliveryTask::where('rider_id', $user->id)->where('status', TaskStatus::Delivered->value)->count(),
            'km' => (float) DeliveryTask::where('rider_id', $user->id)->where('status', TaskStatus::Delivered->value)->sum('distance_km'),
            'meals_donated' => (int) Allocation::completed()
                ->join('food_listings', 'food_listings.id', '=', 'allocations.food_listing_id')
                ->where('food_listings.donor_id', $user->id)->sum('allocations.meals_saved'),
            'donations' => Allocation::completed()
                ->join('food_listings', 'food_listings.id', '=', 'allocations.food_listing_id')
                ->where('food_listings.donor_id', $user->id)->count(),
            default => 0,
        };
    }

    /** Progress towards each badge for a profile page. */
    public function progress(User $user): array
    {
        $owned = $user->badges()->get()->keyBy('id');

        return Badge::where('role', $user->role->value)->orderBy('threshold')->get()
            ->map(fn (Badge $b) => [
                'badge' => $b,
                'earned_at' => $owned[$b->id]->pivot->awarded_at ?? null,
                'value' => $v = $this->metric($user, $b->metric),
                'percent' => min(100, (int) round($v / max($b->threshold, 1) * 100)),
            ])->all();
    }
}
