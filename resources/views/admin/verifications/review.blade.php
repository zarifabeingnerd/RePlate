{{-- One application: registration details, documents and the three decisions. --}}
@extends('layouts.app')

@php
    use App\Enums\UserStatus;
    $org = $user->organization;
    $details = array_filter([
        $org ? 'Organization name' : 'Name' => $user->displayName(),
        'Registering as' => trim($user->role->label().($org ? ' · '.$org->type?->label() : '')),
        'Registration number' => $org ? ($org->registration_number ?? 'Not given') : null,
        'Address' => $org?->address ?? $user->address ?? 'Not given',
        'Contact person' => $user->name.($user->phone ? ' · '.$user->phone : ''),
        'Email' => $user->email,
    ]);
@endphp

@section('title', 'Review: '.$user->displayName())
@section('back', route('admin.verifications.index'))
@section('header', 'Review: '.$user->displayName())
@section('subheader', 'Registered '.$user->created_at->format('M j, Y'))
@section('headtools')<x-status :status="$user->status" />@endsection

@section('content')
    <div class="row g-4 mb-4">
        <div class="col-lg-6"><div class="card h-100"><div class="card-body">
            <h2 class="h6 mb-3">Registration details</h2>
            <dl class="boxed mb-0">
                @foreach ($details as $label => $value)<dt>{{ $label }}</dt><dd>{{ $value }}</dd>@endforeach
            </dl>
        </div></div></div>
        <div class="col-lg-6"><div class="card"><div class="card-body">
            <h2 class="h6 mb-3">Submitted documents</h2>
            @forelse ($user->verificationRequests->sortByDesc('id') as $v)
                <div class="doc-row">
                    <i class="bi bi-{{ ['approved' => 'check-circle-fill text-primary', 'rejected' => 'x-circle-fill text-danger'][$v->status->value] ?? 'file-earmark-text' }}"></i>
                    <div class="flex-grow-1">
                        <div class="fw-semibold small">{{ \App\Models\VerificationRequest::DOCUMENT_TYPES[$v->document_type] ?? $v->document_type }}</div>
                        <div class="small text-muted">{{ $v->document_number ? 'No. '.$v->document_number.' · ' : '' }}{{ $v->status->label() }} · {{ $v->created_at->format('M j, Y') }}</div>
                        @if ($v->review_notes)<div class="small text-muted">{{ $v->review_notes }}</div>@endif
                    </div>
                    <a href="{{ route('admin.verifications.document', $v) }}" target="_blank" rel="noopener" class="small fw-semibold">View</a>
                </div>
            @empty
                <x-empty icon="file-earmark" title="No documents yet">Ask the applicant to upload one from their verification page.</x-empty>
            @endforelse
        </div></div></div>
    </div>
    <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
        @if ($user->status === UserStatus::Pending)
            <a class="btn btn-outline-secondary" href="{{ route('admin.users.request-info', $user) }}">Request information</a>
            <a class="btn btn-outline-danger" href="{{ route('admin.users.reject.form', $user) }}">Reject application</a>
        @else
            <a class="btn btn-outline-secondary" href="{{ route('admin.users.show', $user) }}">Open profile</a>
        @endif
        @if (in_array($user->status, [UserStatus::Pending, UserStatus::Rejected], true))
            <a class="btn btn-primary" href="{{ route('admin.users.approve.form', $user) }}"><i class="bi bi-check2"></i> Approve &amp; activate</a>
        @endif
    </div>
@endsection
