@extends('layouts.guest')
@section('title', 'Confirm password')
@section('content')
<div class="panel-sand p-4"><div>
    <h1 class="h3 text-primary">Confirm your password</h1>
    <p class="text-muted small">This is a secure area. Please confirm your password to continue.</p>
    <form method="POST" action="{{ route('password.confirm') }}">@csrf
        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
        <button class="btn btn-primary w-100">Confirm</button>
    </form>
</div></div>
@endsection
