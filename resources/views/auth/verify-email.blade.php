@extends('layouts.guest')
@section('title', 'Verify email')
@section('content')
<div class="panel-sand p-4"><div>
    <h1 class="h3 text-primary">Verify your email</h1>
    <p class="text-muted">Click the link we emailed you. Didn't get it?</p>
    @if (session('status') == 'verification-link-sent')<div class="alert alert-success">A new link has been sent.</div>@endif
    <div class="d-flex justify-content-between">
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn btn-primary">Resend email</button></form>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-link">Log out</button></form>
    </div>
</div></div>
@endsection
