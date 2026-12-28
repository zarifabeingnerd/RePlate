@extends('layouts.app')

@php
    $waitingRider = $stats['allocations']['awaiting_rider'] ?? 0;
    $alerts = array_filter([
        $pendingVerifications ? ['patch-check', 'Documents to review', $pendingVerifications.' waiting in the verification queue', 'Review', route('admin.verifications.index')] : null,
        $stats['open_reports'] ? ['flag', 'Open disputes', $stats['open_reports'].' not resolved yet', 'Open', route('admin.reports.index')] : null,
        $waitingRider ? ['bicycle', 'Deliveries without a volunteer', $waitingRider.' waiting for someone to accept', 'View', route('admin.deliveries.index')] : null,
        $withoutDocument ? ['file-earmark', 'Applicants without a document', $withoutDocument.' registered but have nothing waiting for review', 'View', route('admin.users.index', ['status' => 'pending'])] : null,
    ]);
@endphp

@section('title', 'Home')
@section('header')Welcome back, {{ auth()->user()->name }} <span aria-hidden="true">👋</span>@endsection
@section('subheader', 'Here is what needs your attention today')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6"><a class="card big-stat" href="{{ route('admin.verifications.index') }}"><span>Pending verifications<i class="bi bi-patch-check"></i></span><strong>{{ number_format($pendingVerifications) }}</strong></a></div>
        <div class="col-sm-6"><a class="card big-stat" href="{{ route('admin.users.index', ['status' => 'active']) }}"><span>Active users<i class="bi bi-people"></i></span><strong>{{ number_format($activeUsers) }}</strong></a></div>
    </div>

    <h2 class="h5 mb-3">Needs attention</h2>
    @forelse ($alerts as [$icon, $title, $text, $action, $url])
        <div class="card row-card"><i class="bi bi-{{ $icon }} lead-icon"></i><div class="what"><div class="fw-semibold">{{ $title }}</div><div class="small text-muted">{{ $text }}</div></div><a class="btn btn-sm btn-outline-amber" href="{{ $url }}" aria-label="{{ $action }}: {{ $title }}">{{ $action }}</a></div>
    @empty
        <div class="card row-card"><i class="bi bi-check-circle lead-icon"></i><div class="what">Nothing is waiting for you.</div></div>
    @endforelse

    <h2 class="h5 mt-4 mb-3">Platform overview</h2>
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><x-stat label="Meals saved" :value="number_format($stats['meals'])" icon="egg-fried" /></div>
        <div class="col-6 col-xl-3"><x-stat label="Food rescued" :value="number_format($stats['kg'], 1).' kg'" icon="basket" /></div>
        <div class="col-6 col-xl-3"><x-stat label="CO₂e avoided" :value="number_format($stats['co2'], 1).' kg'" icon="cloud-check" /></div>
        <div class="col-6 col-xl-3"><x-stat label="Completed donations" :value="number_format($stats['donations'])" icon="check2-circle" /></div>
        <div class="col-6 col-md-4"><x-stat label="Donors" :value="number_format($stats['users']['donor'])" icon="shop" /></div>
        <div class="col-6 col-md-4"><x-stat label="Recipients" :value="number_format($stats['users']['recipient'])" icon="people" /></div>
        <div class="col-6 col-md-4"><x-stat label="Riders" :value="number_format($stats['users']['rider'])" icon="bicycle" /></div>
        <div class="col-6 col-md-6"><x-stat label="Active delivery tasks" :value="number_format($stats['active_tasks'])" icon="truck" /></div>
        <div class="col-12 col-md-6"><x-stat label="Allocation success rate" :value="$stats['success_rate'] !== null ? $stats['success_rate'].'%' : '—'" icon="graph-up-arrow" hint="Completed ÷ non-cancelled allocations" /></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header fw-semibold">Meals saved per month</div>
                <div class="card-body">
                    <x-bar-chart :labels="$series['labels']" :values="$series['meals']" suffix=" meals" />
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Pending approvals</span>
                    <a href="{{ route('admin.verifications.index') }}" class="small">
                        {{ $pendingVerifications }} document{{ $pendingVerifications === 1 ? '' : 's' }} to review
                    </a>
                </div>
                @if ($pendingUsers->isEmpty())
                    <div class="card-body"><x-empty icon="patch-check" title="No users waiting for approval" /></div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($pendingUsers as $u)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <div class="text-truncate">
                                    <div class="fw-semibold text-truncate">{{ $u->displayName() }}</div>
                                    <div class="small text-muted">{{ $u->role->label() }} · {{ $u->created_at->diffForHumans() }}</div>
                                </div>
                                <a href="{{ route('admin.users.review', $u) }}" class="btn btn-sm btn-outline-primary">Review</a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="card-footer bg-transparent text-end"><a href="{{ route('admin.users.index', ['status' => 'pending']) }}" class="small">All pending users</a></div>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Open reports</span>
                    <a href="{{ route('admin.reports.index') }}" class="small">View all</a>
                </div>
                @if ($reports->isEmpty())
                    <div class="card-body"><x-empty icon="flag" title="No open reports" /></div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($reports as $r)
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between gap-2">
                                    <a href="{{ route('admin.reports.show', $r) }}" class="fw-semibold text-decoration-none">#{{ $r->id }} {{ $r->reason->label() }}</a>
                                    <x-status :status="$r->status" />
                                </div>
                                <div class="small text-muted">By {{ $r->reporter->displayName() }} · {{ $r->created_at->diffForHumans() }}</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold">Recent activity</div>
                @if ($activity->isEmpty())
                    <div class="card-body"><x-empty icon="activity" title="No activity yet" /></div>
                @else
                    <ul class="list-group list-group-flush small">
                        @foreach ($activity as $e)
                            <li class="list-group-item">
                                <div><span class="fw-semibold">{{ $e->label() }}</span>
                                    @if ($e->listing)
                                        · <a href="{{ route('admin.listings.show', $e->listing) }}">{{ \Illuminate\Support\Str::limit($e->listing->title, 40) }}</a>
                                    @endif
                                </div>
                                <div class="text-muted">{{ $e->actor?->displayName() ?? 'System' }} · {{ $e->created_at?->diffForHumans() }}</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold">Top donors</div>
                @if (empty($topDonors))
                    <div class="card-body"><x-empty icon="trophy" title="No completed donations yet" /></div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Donor</th><th class="text-end">Meals</th><th class="text-end">Donations</th></tr></thead>
                            <tbody>
                                @foreach ($topDonors as $row)
                                    <tr>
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
@endsection
