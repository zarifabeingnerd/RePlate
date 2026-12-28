{{-- Signed-in shell: green sidebar, page title bar, content (web reference: all dashboard frames). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="icon" href="/images/logo.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php($user = auth()->user())
<body class="role-{{ $user->role->value }}">
<div class="rp-mobilebar d-lg-none">
    <a class="rp-brand" href="{{ route('dashboard') }}"><img src="/images/logo.svg" alt="">RePlate</a>
    <button class="btn btn-link text-white p-1" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open menu"><i class="bi bi-list fs-3"></i></button>
</div>
<div class="rp-shell">
    <aside id="sidebar" class="rp-sidebar offcanvas-lg offcanvas-start" tabindex="-1" aria-label="Main navigation">
        @include('layouts.sidebar')
    </aside>
    <main class="rp-main">
        <div class="rp-topbar">
            @hasSection('back')<a class="back" href="@yield('back')" aria-label="Back"><i class="bi bi-arrow-left"></i></a>@endif
            <div>
                <h1>@yield('header', 'RePlate')</h1>
                @hasSection('subheader')<div class="sub">@yield('subheader')</div>@endif
            </div>
            @hasSection('headtools')<div class="headtools">@yield('headtools')</div>@endif
            <div class="tools">
                <div class="dropdown" data-bell="{{ route('live.notifications') }}">
                    <a href="#" data-bs-toggle="dropdown" aria-label="Notifications" role="button" aria-expanded="false">
                        <i class="bi bi-bell fs-5"></i>
                        <span class="badge rounded-pill bg-danger notification-dot d-none" data-bell-count>0</span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end shadow p-0" style="width: min(340px, 92vw); max-height: 420px; overflow-y: auto;">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <strong>Notifications</strong>
                            <a class="small" href="{{ route('notifications.index') }}">View all</a>
                        </div>
                        <ul class="list-unstyled mb-0" data-bell-list><li><span class="dropdown-item-text text-muted small">Loading…</span></li></ul>
                    </div>
                </div>
                <div class="dropdown">
                    <a href="#" class="dropdown-toggle fw-semibold" data-bs-toggle="dropdown" role="button" aria-expanded="false">
                        <i class="bi bi-person-circle d-md-none"></i><span class="d-none d-md-inline">{{ \Illuminate\Support\Str::limit($user->displayName(), 26) }}</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-gear me-2"></i>Profile & settings</a></li>
                        @unless($user->isAdmin())
                            <li><a class="dropdown-item" href="{{ route('account.status') }}"><i class="bi bi-shield-check me-2"></i>Verification</a></li>
                            @if ($user->isActive())<li><a class="dropdown-item" href="{{ route('reports.index') }}"><i class="bi bi-flag me-2"></i>My reports</a></li>@endif
                        @endunless
                        <li><hr class="dropdown-divider"></li>
                        <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Log out</button></form></li>
                    </ul>
                </div>
            </div>
        </div>

        @if (! $user->isActive() && ! request()->routeIs('account.status'))
            <div class="alert alert-warning"><i class="bi bi-hourglass-split me-1"></i> Your account is <strong>{{ strtolower($user->status->label()) }}</strong>. <a href="{{ route('account.status') }}">See verification status</a>.</div>
        @endif
        @include('layouts.flash')
        @hasSection('actions')<div class="d-flex flex-wrap gap-2 mb-4">@yield('actions')</div>@endif
        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>
