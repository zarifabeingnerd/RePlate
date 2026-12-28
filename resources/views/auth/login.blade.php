@extends('layouts.guest')
@section('title', 'Log in')
@php
    $entryRoles = [
        'donor' => ['shop', 'Food donor', 'Restaurants, caterers and households.', 'Good food should end up on a plate. List what is left, and someone nearby will be glad of it.'],
        'recipient' => ['people', 'Recipient', 'NGOs, shelters and families.', 'See what is available near you today, and request only what you can use.'],
        'supershop' => ['cart3', 'Supershop', 'Grocery stores with regular surplus.', 'Turn unsold stock into meals, and have the numbers ready for your sustainability report.'],
        'rider' => ['bicycle', 'Volunteer rider', 'Pick up and deliver nearby.', 'One short ride can carry dinner for a whole shelter.'],
    ];
    $as = request('as');
    $as = isset($entryRoles[$as]) ? $as : ($errors->any() || request('as') === 'any' ? 'donor' : null);
@endphp
@section('wide')
@if (! $as)
    <main class="container py-5" style="max-width: 820px">
        <div class="text-center mb-4"><h1 class="text-primary">Let's start RePlating</h1><p class="text-muted">Choose how you take part to log in.</p></div>
        @include('layouts.flash')
        <form method="GET" action="{{ route('login') }}" class="panel-sand p-4">
            <div class="row g-3">
                @foreach ($entryRoles as $key => [$icon, $label, $desc])
                    <div class="col-sm-6"><label class="option"><input type="radio" name="as" value="{{ $key }}" @checked($loop->first)><span class="box">
                        <span class="d-flex justify-content-between mb-2"><span class="icon-dot soft"><i class="bi bi-{{ $icon }}"></i></span><span class="badge pill-ok chosen align-self-start">Selected</span></span>
                        <span class="d-block fw-semibold">{{ $label }}</span><span class="small text-muted">{{ $desc }}</span></span></label></div>
                @endforeach
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4">
                <button class="btn btn-primary btn-lg">Continue</button>
                <span class="small">New to RePlate? <a href="{{ route('register') }}">Create an account</a></span>
            </div>
        </form>
        <p class="text-center small text-muted mt-3 mb-0">Administrator? <a href="{{ route('admin.login') }}">Log in here</a></p>
    </main>
@else
    <main class="auth-split">
        <div class="quote">
            <span class="icon-dot lg mb-4" style="background: var(--rp-cream); color: var(--rp-green)"><i class="bi bi-{{ $entryRoles[$as][0] }}"></i></span>
            <p class="big">{{ $entryRoles[$as][3] }}</p>
            <p class="mb-0" style="color: #dbe7d9">Every handover on RePlate is confirmed with a one-time code.</p>
        </div>
        <div class="form-side"><div>
            <h1 class="h2 text-primary">Log back in</h1>
            <p class="text-muted">Welcome back. Enter your details to continue.</p>
            @foreach (['success' => 'success', 'status' => 'info', 'error' => 'danger'] as $k => $t)@if (session($k))<div class="alert alert-{{ $t }}">{{ session($k) }}</div>@endif @endforeach
            <form method="POST" action="{{ route('login') }}">@csrf
                <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
                <div class="d-flex justify-content-between"><label class="form-label" for="f-password">Password</label><a class="small text-amber" href="{{ route('password.request') }}">Forgot password?</a></div>
                <x-field name="password" type="password" required autocomplete="current-password" />
                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Keep me logged in</label></div>
                <button class="btn btn-primary btn-lg w-100">Log in</button>
            </form>
            <p class="text-center small mt-3 mb-1">New to RePlate? <a href="{{ route('register', $as === 'supershop' ? ['role' => 'donor', 'type' => 'grocery'] : ['role' => $as]) }}">Create an account</a></p>
            <p class="text-center small mb-0"><a href="{{ route('login') }}">Choose another role</a></p>
        </div></div>
    </main>
@endif
@endsection
