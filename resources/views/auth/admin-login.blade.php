@extends('layouts.guest')
@section('title', 'Admin login')
@section('wide')
<main class="admin-login">
    <div class="card"><div class="card-body p-4 p-sm-5">
        <div class="text-center mb-4">
            <span class="rp-brand mb-2"><img src="/images/logo.svg" alt="">RePlate</span>
            <h1 class="h4 mb-1">Admin login</h1>
            <p class="small text-muted mb-0">Sign in to manage RePlate</p>
        </div>
        @foreach (['success' => 'success', 'status' => 'info', 'error' => 'danger'] as $k => $t)@if (session($k))<div class="alert alert-{{ $t }}">{{ session($k) }}</div>@endif @endforeach
        <form method="POST" action="{{ route('login') }}">@csrf
            <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
            <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
            <button class="btn btn-coral w-100">Log in</button>
        </form>
        <p class="text-center small mt-3 mb-0"><a href="{{ route('password.request') }}">Forgot password?</a> · <a href="{{ route('login') }}">Not an administrator?</a></p>
    </div></div>
</main>
@endsection
