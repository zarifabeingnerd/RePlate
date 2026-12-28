@php
    $user = auth()->user();
    $shop = $user->isDonor() && ($user->organization?->type?->value === 'grocery');
    $link = fn (string $route, string $icon, string $label, ?string $pattern = null) => [
        'href' => route($route), 'icon' => $icon, 'label' => $label,
        'active' => request()->routeIs(...explode('|', $pattern ?? $route)),
    ];
    // The result of an application belongs to Verification, a suspension to Users.
    $outcome = request()->routeIs('admin.users.outcome') && request()->route('user')->status->value !== 'suspended' ? 'admin.verifications.*|admin.users.outcome' : 'admin.verifications.*';
    $links = ! $user->isActive() ? [$link('account.status', 'shield-check', 'Verification')] : match ($user->role->value) {
        'donor' => $shop ? [
            $link('donor.dashboard', 'house-door', 'Home'),
            $link('donor.listings.index', 'basket', 'Listings', 'donor.listings.*'),
            $link('donor.handovers.index', 'calendar-check', 'Reservations', 'donor.handovers.*|allocations.*'),
            $link('donor.recurring.index', 'arrow-repeat', 'Schedules', 'donor.recurring.*'),
            $link('donor.impact', 'bar-chart', 'CSR reports'),
        ] : [
            $link('donor.dashboard', 'house-door', 'Home'),
            $link('donor.listings.index', 'list-ul', 'Listings', 'donor.listings.*'),
            $link('donor.handovers.index', 'qr-code-scan', 'Pickups', 'donor.handovers.*|allocations.*'),
            $link('donor.recurring.index', 'arrow-repeat', 'Schedules', 'donor.recurring.*'),
            $link('donor.impact', 'bar-chart', 'Impact'),
        ],
        'recipient' => [
            $link('recipient.dashboard', 'house-door', 'Home'),
            $link('recipient.listings.index', 'basket', 'Food', 'recipient.listings.*'),
            $link('recipient.claims.index', 'clock-history', 'History', 'recipient.claims.*|allocations.*'),
        ],
        'rider' => [
            $link('rider.dashboard', 'house-door', 'Home'),
            $link('rider.tasks.index', 'bicycle', 'Deliveries', 'rider.tasks.index|rider.tasks.show|allocations.*'),
            $link('rider.tasks.history', 'clock-history', 'History'),
            $link('rider.rewards', 'award', 'Rewards'),
        ],
        'admin' => [
            $link('admin.dashboard', 'house-door', 'Home'),
            $link('admin.verifications.index', 'patch-check', 'Verification', $outcome.'|admin.users.review|admin.users.request-info|admin.users.approve.form|admin.users.reject.form') + ['dot' => \App\Models\VerificationRequest::where('status', 'pending')->exists()],
            $link('admin.users.index', 'people', 'Users', 'admin.users.index|admin.users.show|admin.users.suspend.form'.($outcome === 'admin.verifications.*' ? '|admin.users.outcome' : '')),
            $link('admin.csr.index', 'file-earmark-bar-graph', 'CSR reports', 'admin.csr.*'),
            $link('admin.listings.index', 'basket', 'Donations', 'admin.listings.*') + ['group' => 'Operations'],
            $link('admin.deliveries.index', 'truck', 'Deliveries'),
            $link('admin.reports.index', 'flag', 'Disputes', 'admin.reports.*'),
            $link('admin.categories.index', 'tags', 'Categories'),
            $link('admin.announcements.index', 'megaphone', 'Announcements'),
            $link('admin.analytics', 'bar-chart', 'Analytics'),
        ],
    };
    $links[] = $link('profile.edit', 'person', 'Profile');
@endphp
<div class="inner">
    <a class="rp-brand" href="{{ route('dashboard') }}"><img src="/images/logo.svg" alt="">@if ($user->isAdmin())<span>RePlate<small>Admin panel</small></span>@else{{ 'RePlate' }}@endif</a>
    <nav class="nav flex-column">
        @foreach ($links as $l)
            @isset($l['group'])<span class="group">{{ $l['group'] }}</span>@endisset
            <a class="nav-link {{ $l['active'] ? 'active' : '' }}" href="{{ $l['href'] }}" @if ($l['active']) aria-current="page" @endif><i class="bi bi-{{ $l['icon'] }}"></i>{{ $l['label'] }}@if ($l['dot'] ?? false)<span class="dot" title="Waiting for review"></span>@endif</a>
        @endforeach
    </nav>
    <a class="who" href="{{ route('profile.edit') }}">
        <x-avatar :user="$user" />
        <span class="lh-sm"><span class="d-block fw-semibold">{{ \Illuminate\Support\Str::limit($user->displayName(), 20) }}</span><span class="small opacity-75">{{ $shop ? 'Supershop' : $user->role->label() }}</span></span>
    </a>
    @if ($user->isAdmin())
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn logout"><i class="bi bi-box-arrow-left"></i> Log out</button></form>
    @endif
</div>
