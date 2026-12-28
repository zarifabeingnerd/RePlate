@extends('layouts.app')
@section('title', 'Account verification')
@section('header', 'Account verification')
@section('subheader', 'We check every account before it can donate, claim or deliver.')
@section('content')
@php
    $status = $user->status->value;
    $pendingDoc = $requests->first(fn ($r) => $r->status->value === 'pending');
    [$icon, $title, $text] = match (true) {
        $status === 'active' => ['patch-check', 'You are verified', 'Your account has full access to the '.strtolower($user->role->label()).' features.'],
        $status === 'rejected' => ['x-circle', 'We could not verify you', 'Reason: '.($user->status_reason ?: 'not given').'. Upload a new document to try again.'],
        $status === 'suspended' => ['slash-circle', 'Your account is suspended', 'Reason: '.($user->status_reason ?: 'not given').'. Contact support if you think this is a mistake.'],
        (bool) $pendingDoc => ['hourglass-split', 'Verifying your credentials', 'An administrator is reviewing your document. We will notify you as soon as it is approved.'],
        default => ['file-earmark-arrow-up', 'One more step', 'Upload an official document so an administrator can verify your account.'],
    };
@endphp
<div class="row g-4 justify-content-center">
    <div class="col-lg-5">
        <div class="panel-sand text-center p-4">
            <span class="icon-dot lg mb-3"><i class="bi bi-{{ $icon }}"></i></span>
            <h2 class="h4 text-primary">{{ $title }}</h2>
            <p class="text-muted">{{ $text }}</p>
            <div class="bg-white rounded-3 p-3 text-start d-flex justify-content-between align-items-center gap-3 mb-3">
                <div><div class="fw-semibold">{{ $user->displayName() }}</div><div class="small text-muted">{{ $user->organization?->type->label() ?? $user->role->label() }}</div></div>
                <x-status :status="$user->status" />
            </div>
            @if ($status === 'active')
                <a class="btn btn-primary btn-lg w-100" href="{{ route($user->dashboardRoute()) }}">Go to home</a>
            @elseif ($status !== 'suspended')
                <a class="btn btn-primary w-100" href="{{ route('account.status') }}"><i class="bi bi-arrow-clockwise"></i> Check status</a>
            @endif
        </div>
    </div>
    <div class="col-lg-6">
        @if (! $pendingDoc && $status !== 'suspended')
        <div class="card mb-4"><div class="card-body p-4">
            <h2 class="h5">Verification document</h2>
            <form method="POST" action="{{ route('account.verification') }}" enctype="multipart/form-data">@csrf
                <x-select name="document_type" label="Document type" :options="\App\Models\VerificationRequest::DOCUMENT_TYPES" placeholder="Choose…" required />
                <x-field name="document_number" label="Document number (optional)" />
                <div class="dropzone mb-2" data-dropzone>
                    <i class="bi bi-cloud-arrow-up fs-2 text-primary"></i>
                    <div class="fw-semibold" data-file-name>Drop a file here or click to choose</div>
                    <div class="small text-muted">JPG, PNG or PDF, up to {{ config('replate.uploads.max_document_kb') / 1024 }} MB</div>
                    <input type="file" name="document" aria-label="Verification document" accept=".jpg,.jpeg,.png,.pdf" required>
                </div>
                @error('document')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                <p class="small text-muted"><i class="bi bi-lock"></i> Stored privately. Only administrators can open it.</p>
                <button class="btn btn-primary w-100">Submit for review</button>
            </form>
        </div></div>
        @endif
        <div class="card"><div class="card-body p-4">
            <h2 class="h6">Submission history</h2>
            @forelse ($requests as $r)
                <div class="d-flex justify-content-between align-items-center gap-2 border-top py-2">
                    <div>{{ \App\Models\VerificationRequest::DOCUMENT_TYPES[$r->document_type] ?? $r->document_type }}<div class="small text-muted">{{ $r->created_at->format('M j, Y g:i A') }}@if ($r->review_notes) · {{ $r->review_notes }}@endif</div></div>
                    <x-status :status="$r->status" />
                </div>
            @empty
                <x-empty icon="file-earmark-check" title="No documents submitted yet" />
            @endforelse
        </div></div>
    </div>
</div>
@endsection
