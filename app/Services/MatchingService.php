<?php

namespace App\Services;

use App\Enums\AllocationStatus;
use App\Enums\UserRole;
use App\Models\Allocation;
use App\Models\FoodListing;
use App\Models\User;
use App\Notifications\NewListingNearby;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Finds nearby listings for recipients and suitable recipients for
 * listings (real-time matching on location, category, capacity, priority).
 */
class MatchingService
{
    /**
     * Claimable listings near a point, with distance attached.
     *
     * @param  array{category?: int|string|null, q?: string|null, min_qty?: int|null, expires_within?: int|null, dietary?: string|null, sort?: string|null}  $filters
     * @return Collection<int, FoodListing>
     */
    public function nearbyListings(?float $lat, ?float $lng, float $radiusKm, array $filters = []): Collection
    {
        $query = FoodListing::query()->claimable()->with(['category', 'images', 'donor.organization']);

        if ($lat !== null && $lng !== null) {
            $query->withinBox($lat, $lng, $radiusKm);
        }

        $this->applyFilters($query, $filters);

        $listings = $query->latest('id')->limit(300)->get()
            ->each(fn (FoodListing $l) => $l->distance_km = Geo::distanceKm($lat, $lng, $l->latitude, $l->longitude))
            ->filter(fn (FoodListing $l) => $l->distance_km === null || $l->distance_km <= $radiusKm);

        return (match ($filters['sort'] ?? 'distance') {
            'expiry' => $listings->sortBy(fn ($l) => $l->expires_at->timestamp),
            'quantity' => $listings->sortByDesc('quantity_remaining'),
            'newest' => $listings->sortByDesc('id'),
            default => $listings->sortBy(fn ($l) => [$l->distance_km ?? PHP_INT_MAX, $l->expires_at->timestamp]),
        })->values();
    }

    public function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['category'])) {
            $query->where('food_category_id', (int) $filters['category']);
        }
        if (! empty($filters['q'])) {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['q']).'%';
            $query->where(fn (Builder $q) => $q->where('title', 'like', $term)->orWhere('description', 'like', $term));
        }
        if (! empty($filters['min_qty'])) {
            $query->where('quantity_remaining', '>=', (int) $filters['min_qty']);
        }
        if (! empty($filters['expires_within'])) {
            $query->where('expires_at', '<=', now()->addHours((int) $filters['expires_within']));
        }
        if (! empty($filters['dietary'])) {
            $query->whereJsonContains('dietary_tags', $filters['dietary']);
        }
        if (! empty($filters['delivery'])) {
            $query->where('needs_delivery', $filters['delivery'] === 'yes');
        }
    }

    /**
     * Rank active recipients for a listing. Recipients at capacity or out of
     * range are excluded; preferred categories boost the score.
     *
     * @return Collection<int, array{user: User, distance_km: float, score: float}>
     */
    public function rankRecipients(FoodListing $listing, ?int $limit = null): Collection
    {
        $radius = (float) config('replate.matching.radius_km');
        $lookback = now()->subDays(config('replate.allocation.fairness_lookback_days'));

        $candidates = User::query()->role(UserRole::Recipient)->active()
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->with('recipientProfile', 'organization')
            ->get();

        $receivedMeals = $this->mealsReceivedSince($candidates->pluck('id')->all(), $lookback);

        return $candidates
            ->map(function (User $user) use ($listing, $radius, $receivedMeals) {
                $profile = $user->recipientProfile;
                $distance = Geo::distanceKm($listing->latitude, $listing->longitude, $user->latitude, $user->longitude);
                if (! $profile || $distance === null || $distance > $radius) {
                    return null;
                }
                if ($this->remainingCapacityMeals($user) <= 0) {
                    return null;
                }

                $received = $receivedMeals[$user->id] ?? 0;
                $score = $this->score($profile->priority_level, $distance, $received, $profile->daily_capacity, 1.0);
                if (in_array($listing->food_category_id, $profile->preferred_category_ids ?? [], false)) {
                    $score += 5;
                }

                return ['user' => $user, 'distance_km' => $distance, 'score' => round($score, 2)];
            })
            ->filter()
            ->sortByDesc('score')
            ->when($limit, fn ($c) => $c->take($limit))
            ->values();
    }

    /** Notify the best-matching recipients that new food is available. */
    public function notifyMatches(FoodListing $listing): void
    {
        $this->rankRecipients($listing, config('replate.matching.notify_top'))
            ->each(fn (array $m) => $m['user']->notify(new NewListingNearby($listing, $m['distance_km'])));
    }

    /**
     * Weighted priority score on a 0–100 scale.
     * Components are normalised to 0..1:
     *  - priority:  recipient priority level / 5
     *  - distance:  1 − distance / radius
     *  - fairness:  1 / (1 + meals received in lookback ÷ daily capacity)
     *  - waiting:   earlier requests within the window score higher
     */
    public function score(int $priorityLevel, float $distanceKm, int $recentMeals, int $capacity, float $waitingFactor): float
    {
        $w = config('replate.allocation.weights');
        $radius = max((float) config('replate.matching.radius_km'), 1.0);

        $components = [
            'priority_level' => min(max($priorityLevel, 1), 5) / 5,
            'distance' => 1 - min($distanceKm, $radius) / $radius,
            'fairness' => 1 / (1 + $recentMeals / max($capacity, 1)),
            'waiting' => min(max($waitingFactor, 0), 1),
        ];

        $total = array_sum($w);
        $sum = 0;
        foreach ($components as $key => $value) {
            $sum += $value * $w[$key];
        }

        return $total > 0 ? $sum / $total * 100 : 0;
    }

    /** Meals a recipient may still receive today (capacity management). */
    public function remainingCapacityMeals(User $recipient): int
    {
        $capacity = $recipient->recipientProfile?->daily_capacity ?? 0;

        return max($capacity - $this->mealsAllocatedToday($recipient), 0);
    }

    public function mealsAllocatedToday(User $recipient): int
    {
        return (int) Allocation::query()
            ->join('food_listings', 'food_listings.id', '=', 'allocations.food_listing_id')
            ->where('allocations.recipient_id', $recipient->id)
            ->whereBetween('allocations.created_at', [now()->startOfDay(), now()->endOfDay()])
            ->whereNotIn('allocations.status', [AllocationStatus::Cancelled->value, AllocationStatus::Failed->value])
            ->selectRaw('COALESCE(SUM(CEIL(allocations.quantity * food_listings.estimated_meals / food_listings.quantity)), 0) as meals')
            ->value('meals');
    }

    /** @return array<int, int> recipient id => meals */
    public function mealsReceivedSince(array $recipientIds, $since): array
    {
        if (! $recipientIds) {
            return [];
        }

        return Allocation::query()
            ->join('food_listings', 'food_listings.id', '=', 'allocations.food_listing_id')
            ->whereIn('allocations.recipient_id', $recipientIds)
            ->whereBetween('allocations.created_at', [$since, now()])
            ->whereNotIn('allocations.status', [AllocationStatus::Cancelled->value, AllocationStatus::Failed->value])
            ->groupBy('allocations.recipient_id')
            ->selectRaw('allocations.recipient_id, SUM(CEIL(allocations.quantity * food_listings.estimated_meals / food_listings.quantity)) as meals')
            ->pluck('meals', 'allocations.recipient_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }
}
