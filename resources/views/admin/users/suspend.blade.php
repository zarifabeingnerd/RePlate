@extends('layouts.app')
@php($reasons = [
    'Food safety' => 'Your account was suspended because of a food safety concern.',
    'Repeated missed handovers' => 'Your account was suspended because of repeated missed handovers.',
    'Incorrect information' => 'Your account was suspended because the information you gave us is not correct.',
    'Misuse' => 'Your account was suspended because it was used against the RePlate rules.',
    'Other' => '',
])
@section('title', 'Suspend '.$user->displayName())
@section('back', route('admin.users.show', $user))
@section('header', 'Suspend account: '.$user->displayName())
@section('subheader', $user->role->label().' · '.$user->email)

@section('content')
    <div class="note-banner bad"><i class="bi bi-exclamation-triangle"></i><div><strong>This takes effect immediately</strong>
        <div>The user can no longer donate, claim or deliver. Live listings are cancelled, and deliveries they accepted but have not picked up go back to other volunteers.</div></div></div>
    <form method="POST" action="{{ route('admin.users.suspend', $user) }}">@csrf
        <div class="row g-4 mb-4">
            <div class="col-lg-7"><div class="card"><div class="card-body">
                <h2 class="h6 mb-3">Suspension details</h2>
                <div class="mb-3"><label class="form-label" for="preset">Reason</label>
                    <select id="preset" class="form-select" data-fill="#f-reason"><option value="" data-text="">Choose a reason…</option>
                        @foreach ($reasons as $label => $text)<option data-text="{{ $text }}">{{ $label }}</option>@endforeach
                    </select></div>
                <div class="mb-3"><div class="form-label">Duration</div>Until an administrator reinstates the account</div>
                <x-field name="reason" type="textarea" label="Message to the user" required maxlength="255" help="Up to 255 characters. The user is notified automatically." />
            </div></div></div>
            <div class="col-lg-5"><div class="card"><div class="card-body">
                <h2 class="h6 mb-3">What this affects</h2>
                <dl class="kv-rows">@foreach ($activity as $label => $count)<div><dt>{{ $label }}</dt><dd>{{ $count }}</dd></div>@endforeach</dl>
            </div></div></div>
        </div>
        <button class="btn btn-red">Suspend account</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.users.show', $user) }}">Cancel</a>
    </form>
@endsection
