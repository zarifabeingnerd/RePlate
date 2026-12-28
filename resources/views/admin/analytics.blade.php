@extends('layouts.app')

@php
    use App\Enums\AllocationStatus;
    use App\Enums\ListingStatus;
    $listingTotal = array_sum($stats['listings']);
    $allocationTotal = array_sum($stats['allocations']);
    $exports = ['donations' => ['Donations', 'Every allocation with meals, kg and CO₂e', 'box-seam'], 'listings' => ['Listings', 'All listings including removed ones', 'basket'], 'users' => ['Users', 'All accounts (date filter not applied)', 'people']];
@endphp

@section('title', 'Analytics & reports')
@section('header', 'Analytics & reports')
@section('subheader', 'Platform impact over the last 12 months and CSV exports')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><x-stat label="Meals saved" :value="number_format($stats['meals'])" icon="egg-fried" /></div>
        <div class="col-6 col-xl-3"><x-stat label="Food rescued" :value="number_format($stats['kg'], 1).' kg'" icon="basket" /></div>
        <div class="col-6 col-xl-3"><x-stat label="CO₂e avoided" :value="number_format($stats['co2'], 1).' kg'" icon="cloud-check" /></div>
        <div class="col-6 col-xl-3"><x-stat label="Completed donations" :value="number_format($stats['donations'])" icon="check2-circle" /></div>
        <div class="col-6 col-xl-3"><x-stat label="Success rate" :value="$stats['success_rate'] !== null ? $stats['success_rate'].'%' : '—'" icon="graph-up-arrow" /></div>
        <div class="col-6 col-xl-3"><x-stat label="Avg. allocation → completion" :value="$avgPickupMinutes !== null ? \Carbon\CarbonInterval::minutes($avgPickupMinutes)->cascade()->forHumans(['short' => true]) : '—'" icon="stopwatch" hint="Last 500 completed" /></div>
        <div class="col-6 col-xl-3"><x-stat label="Users by role" :value="number_format($stats['users']['donor'] + $stats['users']['recipient'] + $stats['users']['rider'])" icon="people" :hint="$stats['users']['donor'].' donors · '.$stats['users']['recipient'].' recipients · '.$stats['users']['rider'].' riders'" /></div>
        <div class="col-6 col-xl-3"><x-stat label="Open reports" :value="number_format($stats['open_reports'])" icon="flag" :hint="$stats['active_tasks'].' active delivery tasks'" /></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Meals saved per month</div>
                <div class="card-body"><x-bar-chart :labels="$series['labels']" :values="$series['meals']" suffix=" meals" /></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Food rescued per month (kg)</div>
                <div class="card-body"><x-bar-chart :labels="$series['labels']" :values="$series['kg']" suffix=" kg" /></div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Impact by category</div>
                @if (empty($categories))
                    <div class="card-body"><x-empty icon="tags" title="No completed donations yet" /></div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr><th>Category</th><th class="text-end">Meals</th><th class="text-end">Kg</th></tr></thead>
                            <tbody>
                                @foreach ($categories as $row)
                                    <tr><td>{{ $row['name'] }}</td><td class="text-end">{{ number_format($row['meals']) }}</td><td class="text-end">{{ number_format($row['kg'], 1) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Top donors</div>
                @if (empty($topDonors))
                    <div class="card-body"><x-empty icon="trophy" title="No completed donations yet" /></div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr><th>#</th><th>Donor</th><th class="text-end">Meals</th><th class="text-end">Donations</th></tr></thead>
                            <tbody>
                                @foreach ($topDonors as $row)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td><a href="{{ route('admin.users.show', $row['user']) }}">{{ $row['user']->displayName() }}</a></td>
                                        <td class="text-end">{{ number_format($row['meals']) }}</td>
                                        <td class="text-end">{{ number_format($row['donations']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Listings by status</div>
                @if ($listingTotal === 0)
                    <div class="card-body"><x-empty icon="basket" title="No listings yet" /></div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr><th>Status</th><th class="text-end">Count</th><th class="text-end">Share</th></tr></thead>
                            <tbody>
                                @foreach ($stats['listings'] as $value => $count)
                                    <tr>
                                        <td><x-status :status="ListingStatus::tryFrom($value) ?? $value" /></td>
                                        <td class="text-end">{{ number_format($count) }}</td>
                                        <td class="text-end">{{ round($count / $listingTotal * 100, 1) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot><tr class="fw-semibold"><td>Total</td><td class="text-end">{{ number_format($listingTotal) }}</td><td></td></tr></tfoot>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Allocations by status</div>
                @if ($allocationTotal === 0)
                    <div class="card-body"><x-empty icon="truck" title="No allocations yet" /></div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr><th>Status</th><th class="text-end">Count</th><th class="text-end">Share</th></tr></thead>
                            <tbody>
                                @foreach ($stats['allocations'] as $value => $count)
                                    <tr>
                                        <td><x-status :status="AllocationStatus::tryFrom($value) ?? $value" /></td>
                                        <td class="text-end">{{ number_format($count) }}</td>
                                        <td class="text-end">{{ round($count / $allocationTotal * 100, 1) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot><tr class="fw-semibold"><td>Total</td><td class="text-end">{{ number_format($allocationTotal) }}</td><td></td></tr></tfoot>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold"><i class="bi bi-filetype-csv"></i> CSV exports</div>
        <div class="card-body">
            <div class="row g-3">
                @foreach ($exports as $type => [$label, $desc, $icon])
                    <div class="col-md-4">
                        <form method="GET" action="{{ route('admin.exports', $type) }}" class="border rounded p-3 h-100">
                            <div class="fw-semibold"><i class="bi bi-{{ $icon }}"></i> {{ $label }}</div>
                            <div class="small text-muted mb-2">{{ $desc }}</div>
                            @if ($type !== 'users')
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label class="form-label small mb-1" for="from-{{ $type }}">From</label>
                                        <input type="date" id="from-{{ $type }}" name="from" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small mb-1" for="to-{{ $type }}">To</label>
                                        <input type="date" id="to-{{ $type }}" name="to" class="form-control form-control-sm">
                                    </div>
                                </div>
                            @endif
                            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i> Download CSV</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
