{{-- Confirmation after approve, reject or suspend. Everything shown is read back from the database. --}}
@extends('layouts.app')
@php
    [$tone, $icon, $title, $text, $next, $note] = match ($user->status->value) {
        'active' => ['ok', 'check-circle', 'Account active', $user->displayName().' can now use RePlate.', 'The user can log in and start right away.', 'You can change a recipient’s priority or suspend the account from the profile.'],
        'rejected' => ['bad', 'x-circle', 'Application rejected', $user->displayName().' has been told why.', 'The account stays closed until a new application is approved.', 'If the applicant uploads a new document, the application returns to the queue.'],
        default => ['bad', 'slash-circle', 'Account suspended', $user->displayName().' can no longer use RePlate.', 'Any live listings were cancelled, and any accepted deliveries went back to other volunteers.', 'The suspension has no end date. Reinstate the account from the profile.'],
    };
    $verification = $user->status->value !== 'suspended';
@endphp
@section('title', $title)
@section('back', $verification ? route('admin.verifications.index') : route('admin.users.index'))
@section('header', $title.': '.$user->displayName())
@section('subheader', $user->role->label().' · '.$user->email)

@section('content')
    <div class="note-banner {{ $tone }}"><i class="bi bi-{{ $icon }}"></i><div class="flex-grow-1"><strong>{{ $title }}</strong><div>{{ $text }}</div></div><x-status :status="$user->status" /></div>
    <div class="row g-4">
        <div class="col-lg-8"><div class="card"><div class="card-body">
            <h2 class="h6 mb-3">Details</h2>
            <dl class="kv-rows">
                <div><dt>{{ $user->organization ? 'Organization' : 'User' }}</dt><dd>{{ $user->displayName() }}</dd></div>
                <div><dt>Role</dt><dd>{{ $user->role->label() }}</dd></div>
                @if ($user->status_reason)<div class="stack"><dt>Message to the user</dt><dd>{{ $user->status_reason }}</dd></div>@endif
                @if ($user->status->value === 'active' && $user->approved_at)<div><dt>Approved</dt><dd>{{ $user->approved_at->format('M j, Y g:i A') }}</dd></div>@endif
                @if ($user->isRecipient() && $user->status->value === 'active')<div><dt>Priority</dt><dd>{{ $user->recipientProfile?->priority_level }} / 5</dd></div>@endif
                @if ($verification && $review)
                    <div><dt>Reviewed by</dt><dd>{{ $review->reviewer?->name ?? '—' }}, {{ $review->reviewed_at->format('M j, Y g:i A') }}</dd></div>
                    @if ($review->review_notes && $review->review_notes !== $user->status_reason)<div class="stack"><dt>Review notes</dt><dd>{{ $review->review_notes }}</dd></div>@endif
                @endif
                @if ($notice)<div><dt>User notified</dt><dd>{{ $notice->created_at->format('M j, Y g:i A') }}</dd></div>@endif
            </dl>
        </div></div></div>
        <div class="col-lg-4"><div class="card"><div class="card-body">
            <h2 class="h6 mb-2">What happens next</h2>
            <p class="small text-muted">{{ $next }}</p>
            <div class="side-note {{ $tone }}">{{ $note }}</div>
            <a class="btn btn-outline-secondary w-100 mb-2" href="{{ route('admin.users.show', $user) }}">Open profile</a>
            <a class="btn btn-outline-secondary w-100" href="{{ $verification ? route('admin.verifications.index') : route('admin.users.index') }}">{{ $verification ? 'Back to the queue' : 'Back to users' }}</a>
        </div></div></div>
    </div>
@endsection
