@extends('layouts.app')
@section('title', 'Approve '.$user->displayName())
@section('back', route('admin.users.review', $user))
@section('header')Approve &amp; activate: <span class="text-primary">{{ $user->displayName() }}</span>@endsection
@section('subheader', 'Check the summary, then confirm')

@section('content')
    <div class="note-banner ok"><i class="bi bi-check-circle"></i><div><strong>Ready to activate this account</strong>
        <div>The account becomes active, {{ $user->organization ? 'the organization is marked verified, ' : '' }}pending documents are approved and the user is notified.</div></div></div>
    <form method="POST" action="{{ route('admin.users.approve', $user) }}">@csrf
        <div class="row g-4 mb-4">
            <div class="col-lg-6"><div class="card h-100"><div class="card-body">
                <h2 class="h6 mb-3">Application summary</h2>
                <dl class="kv-rows">
                    <div><dt>{{ $user->organization ? 'Organization' : 'Applicant' }}</dt><dd>{{ $user->displayName() }}</dd></div>
                    <div><dt>Role</dt><dd>{{ $user->role->label() }}</dd></div>
                    <div><dt>Address</dt><dd>{{ $user->organization?->address ?? $user->address ?? 'Not given' }}</dd></div>
                    <div><dt>Documents waiting</dt><dd>{{ $user->verificationRequests->where('status', \App\Enums\VerificationStatus::Pending)->count() ?: 'None' }}</dd></div>
                </dl>
            </div></div></div>
            <div class="col-lg-6"><div class="card"><div class="card-body">
                <h2 class="h6 mb-3">Final details</h2>
                @if ($user->isRecipient())
                    <x-select name="priority_level" label="Recipient priority (optional)" :placeholder="'Keep current ('.($user->recipientProfile?->priority_level ?? '—').')'"
                              :options="[1 => '1 (lowest)', 2 => '2', 3 => '3', 4 => '4', 5 => '5 (highest)']" />
                @endif
                <x-field name="notes" type="textarea" label="Review notes (optional)" maxlength="1000" help="Saved with the documents. The applicant can see them." />
            </div></div></div>
        </div>
        <button class="btn btn-primary">Approve &amp; activate</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.users.review', $user) }}">Cancel</a>
    </form>
@endsection
