@extends('layouts.guest')
@section('title', 'Choose a new password')
@section('content')
<div class="panel-sand p-4"><div>
    <h1 class="h3 text-primary mb-3">Choose a new password</h1>
    <form method="POST" action="{{ route('password.store') }}">@csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" label="Email" type="email" :value="$request->email" required />
        <x-field name="password" label="New password" type="password" required autocomplete="new-password" />
        <x-field name="password_confirmation" label="Confirm password" type="password" required />
        <button class="btn btn-primary w-100">Reset password</button>
    </form>
</div></div>
@endsection
