@extends('layouts.guest')
@section('title', 'Forgot password')
@section('content')
<div class="panel-sand p-4"><div>
    <h1 class="h3 text-primary">Reset your password</h1>
    <p class="text-muted small">Enter your email and we'll send a reset link.</p>
    <form method="POST" action="{{ route('password.email') }}">@csrf
        <x-field name="email" label="Email" type="email" required autofocus />
        <button class="btn btn-primary w-100">Email reset link</button>
    </form>
</div></div>
@endsection
