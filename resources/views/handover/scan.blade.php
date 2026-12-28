@extends('layouts.app')
@section('title', 'Confirm handover')
@section('header', 'Confirm handover')
@section('content')
@php($a = $otp->allocation)
<div class="card verify-card"><div class="card-body p-4">
    <div class="small text-muted">{{ $otp->purpose->label() }}</div>
    <h2 class="h5">{{ $a->listing->title }}</h2>
    <p class="mb-2">{{ $a->quantity }} {{ $a->listing->unit->label() }} · holder: {{ $otp->holder->displayName() }}</p>
    @if ($otp->used_at)
        <div class="alert alert-success mb-0">This handover was already confirmed {{ $otp->used_at->diffForHumans() }}.</div>
    @elseif (! $allowed)
        <div class="alert alert-warning mb-0">You are not the person who should confirm this handover. Only the {{ $otp->purpose->value === 'self_pickup' ? 'donor' : 'assigned rider' }} can scan this code.</div>
    @elseif ($otp->expires_at->isPast())
        <div class="alert alert-danger mb-0">This code has expired.</div>
    @else
        <form method="POST" action="{{ route('handover.confirm', $token) }}">@csrf
            <p class="small text-muted">By confirming you state that the food changed hands in person just now.</p>
            <button class="btn btn-primary btn-lg w-100"><i class="bi bi-check2-circle"></i> Confirm handover</button>
        </form>
    @endif
    <a class="d-block mt-3 small" href="{{ route('allocations.show', $a) }}">Open donation details</a>
</div></div>
@endsection
