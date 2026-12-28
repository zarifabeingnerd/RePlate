{{-- Public shell. Sections: `wide` (full-bleed page) or `content` (centred column). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Welcome') · {{ config('app.name') }}</title>
    <link rel="icon" href="/images/logo.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body')">
<header class="site-nav">
    <div class="container d-flex align-items-center justify-content-between gap-3">
        <a class="rp-brand" href="{{ route('home') }}"><img src="/images/logo.svg" alt="">RePlate</a>
        <nav class="links d-none d-md-flex gap-4" aria-label="Site">
            <a href="{{ route('home') }}#how">How it works</a>
            <a href="{{ route('home') }}#who">Who it's for</a>
            <a href="{{ route('home') }}#impact">Impact</a>
            <a href="{{ route('home') }}#faq">FAQ</a>
        </nav>
        <div class="d-flex align-items-center gap-3">
            @auth
                <a class="btn btn-sm btn-primary" href="{{ route('dashboard') }}">Dashboard</a>
            @else
                @unless (request()->routeIs('login'))<a class="fw-semibold text-decoration-none" href="{{ route('login') }}">Log in</a>@endunless
                @unless (request()->routeIs('register'))<a class="btn btn-sm btn-primary" href="{{ route('register') }}">Join now</a>@endunless
            @endauth
        </div>
    </div>
</header>
@hasSection('wide')
    @yield('wide')
@else
    <main class="container py-5" style="max-width: @yield('width', '480px')">
        @include('layouts.flash')
        @yield('content')
    </main>
@endif
@stack('scripts')
</body>
</html>
