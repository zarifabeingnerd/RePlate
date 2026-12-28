<?php

namespace App\Services;

use App\Enums\AllocationStatus;
use App\Enums\ListingStatus;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Allocation;
use App\Models\DeliveryTask;
use App\Models\FoodListing;
use App\Models\FraudReport;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Impact analytics computed from completed allocations (meals saved, food
 * rescued, CO2e avoided). Every number on every dashboard comes from here.
 */
class ImpactService
{
    /** @return array{donations: int, meals: int, kg: float, co2: float} */
    public function totals(Builder $completed): array
    {
        $row = (clone $completed)->selectRaw(
            'COUNT(*) as donations, COALESCE(SUM(allocations.meals_saved),0) as meals, '
            .'COALESCE(SUM(allocations.weight_kg),0) as kg, COALESCE(SUM(allocations.co2_kg),0) as co2'
        )->first();

        return [
            'donations' => (int) $row->donations,
            'meals' => (int) $row->meals,
            'kg' => round((float) $row->kg, 1),
            'co2' => round((float) $row->co2, 1),
        ];
    }

    public function donorCompleted(User $donor, ?CarbonInterface $from = null, ?CarbonInterface $to = null): Builder
    {
        return Allocation::query()->completed()
            ->join('food_listings', 'food_listings.id', '=', 'allocations.food_listing_id')
            ->where('food_listings.donor_id', $donor->id)
            ->when($from, fn ($q) => $q->where('allocations.completed_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('allocations.completed_at', '<=', $to));
    }

    public function forDonor(User $donor): array
    {
        $listings = FoodListing::where('donor_id', $donor->id);

        return $this->totals($this->donorCompleted($donor)) + [
            'listings_total' => (clone $listings)->count(),
            'listings_active' => (clone $listings)->claimable()->count(),
            'listings_expired' => (clone $listings)->where('status', ListingStatus::Expired->value)->count(),
            'recipients_served' => (int) $this->donorCompleted($donor)->distinct()->count('allocations.recipient_id'),
            'pending_handovers' => Allocation::open()
                ->join('food_listings', 'food_listings.id', '=', 'allocations.food_listing_id')
                ->where('food_listings.donor_id', $donor->id)->count(),
        ];
    }

    public function forRecipient(User $recipient): array
    {
        $completed = Allocation::query()->completed()->where('allocations.recipient_id', $recipient->id);

        return $this->totals($completed) + [
            'open_allocations' => Allocation::open()->where('recipient_id', $recipient->id)->count(),
            'pending_claims' => $recipient->claims()->where('status', 'pending')->count(),
        ];
    }

    public function forRider(User $rider): array
    {
        $delivered = DeliveryTask::where('rider_id', $rider->id)->where('status', TaskStatus::Delivered->value);

        return [
            'deliveries' => (clone $delivered)->count(),
            'km' => round((float) (clone $delivered)->sum('distance_km'), 1),
            'points' => (int) ($rider->riderProfile?->points ?? 0),
            'active' => DeliveryTask::where('rider_id', $rider->id)
                ->whereIn('status', [TaskStatus::Accepted->value, TaskStatus::PickedUp->value])->count(),
            'meals' => (int) Allocation::whereIn('id', (clone $delivered)->select('allocation_id'))->sum('meals_saved'),
        ];
    }

    public function platform(): array
    {
        $users = User::query()->selectRaw('role, status, COUNT(*) as c')->groupBy('role', 'status')->get();
        $byRole = fn (UserRole $r) => (int) $users->where('role', $r)->sum('c');

        $listingCounts = FoodListing::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $allocationCounts = Allocation::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        $completedAll = Allocation::query()->completed();
        $allocTotal = max(array_sum($allocationCounts->all()) - (int) ($allocationCounts[AllocationStatus::Cancelled->value] ?? 0), 0);

        return $this->totals($completedAll) + [
            'users' => [
                'donor' => $byRole(UserRole::Donor),
                'recipient' => $byRole(UserRole::Recipient),
                'rider' => $byRole(UserRole::Rider),
                'pending' => (int) $users->where('status', UserStatus::Pending)->sum('c'),
            ],
            'listings' => $listingCounts->map(fn ($c) => (int) $c)->all(),
            'allocations' => $allocationCounts->map(fn ($c) => (int) $c)->all(),
            'success_rate' => $allocTotal > 0
                ? round(($allocationCounts[AllocationStatus::Completed->value] ?? 0) / $allocTotal * 100, 1) : null,
            'open_reports' => FraudReport::whereIn('status', ['open', 'investigating'])->count(),
            'active_tasks' => DeliveryTask::whereIn('status', [TaskStatus::Open->value, TaskStatus::Accepted->value, TaskStatus::PickedUp->value])->count(),
        ];
    }

    /**
     * Meals per month for the last N months (zero-filled).
     *
     * @return array{labels: list<string>, meals: list<int>, kg: list<float>}
     */
    public function monthlySeries(Builder $completed, int $months = 6): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);
        $rows = (clone $completed)->where('allocations.completed_at', '>=', $start)
            ->get(['allocations.completed_at', 'allocations.meals_saved', 'allocations.weight_kg']);

        $labels = $meals = $kg = [];
        for ($i = 0; $i < $months; $i++) {
            $m = $start->copy()->addMonths($i);
            $key = $m->format('Y-m');
            $labels[] = $m->format('M Y');
            $inMonth = $rows->filter(fn ($r) => Carbon::parse($r->completed_at)->format('Y-m') === $key);
            $meals[] = (int) $inMonth->sum('meals_saved');
            $kg[] = round((float) $inMonth->sum('weight_kg'), 1);
        }

        return compact('labels', 'meals', 'kg');
    }

    /** @return list<array{name: string, meals: int, kg: float}> */
    public function categoryBreakdown(Builder $completed): array
    {
        return (clone $completed)
            ->join('food_categories', 'food_categories.id', '=', 'food_listings.food_category_id')
            ->groupBy('food_categories.name')
            ->selectRaw('food_categories.name as name, SUM(allocations.meals_saved) as meals, SUM(allocations.weight_kg) as kg')
            ->orderByDesc('meals')
            ->get()
            ->map(fn ($r) => ['name' => $r->name, 'meals' => (int) $r->meals, 'kg' => round((float) $r->kg, 1)])
            ->all();
    }

    public function allCompletedWithListings(): Builder
    {
        return Allocation::query()->completed()
            ->join('food_listings', 'food_listings.id', '=', 'allocations.food_listing_id');
    }

    /** @return list<array{user: User, meals: int, donations: int}> */
    public function topDonors(int $limit = 5): array
    {
        $rows = $this->allCompletedWithListings()
            ->groupBy('food_listings.donor_id')
            ->selectRaw('food_listings.donor_id, SUM(allocations.meals_saved) as meals, COUNT(*) as donations')
            ->orderByDesc('meals')->limit($limit)->get();
        $users = User::with('organization')->findMany($rows->pluck('donor_id'))->keyBy('id');

        return $rows->map(fn ($r) => [
            'user' => $users[$r->donor_id], 'meals' => (int) $r->meals, 'donations' => (int) $r->donations,
        ])->all();
    }
}
