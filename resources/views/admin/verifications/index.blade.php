{{-- Verification queue (admin reference: "admin-verification queue"). --}}
@extends('layouts.app')

@php($tabs = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'])

@section('title', 'Verification queue')
@section('header', 'Verification queue')
@section('subheader', 'Review the documents people and organizations send to join RePlate')
@section('headtools')
    <ul class="nav nav-pills">
        @foreach ($tabs as $key => $label)
            <li class="nav-item"><a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.verifications.index', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>{{ $label }}</a></li>
        @endforeach
    </ul>
@endsection

@section('content')
    @forelse ($requests as $v)
        @php($open = $v->status === \App\Enums\VerificationStatus::Pending && $v->user->status === \App\Enums\UserStatus::Pending)
        <div class="card row-card">
            <i class="bi bi-{{ ['donor' => 'shop', 'recipient' => 'people', 'rider' => 'bicycle'][$v->user->role->value] ?? 'person' }} lead-icon {{ $v->user->role->value }}"></i>
            <div class="what">
                <div class="fw-semibold">{{ $v->user->displayName() }}</div>
                <div class="small text-muted">{{ $v->user->organization?->type?->label() ?? $v->user->role->label() }} · {{ \App\Models\VerificationRequest::DOCUMENT_TYPES[$v->document_type] ?? $v->document_type }}</div>
                @if ($v->review_notes)<div class="small text-muted"><i class="bi bi-chat-left-text"></i> {{ $v->review_notes }}</div>@endif
            </div>
            <div class="small text-muted when" title="{{ $v->created_at->format('M j, Y g:i A') }}">Sent {{ $v->created_at->diffForHumans() }}@if ($v->reviewer)<br>Reviewed by {{ $v->reviewer->name }}@endif</div>
            <x-status :status="$v->status" />
            <a href="{{ route('admin.users.review', $v->user) }}" class="btn btn-sm {{ $open ? 'btn-primary' : 'btn-outline-secondary' }}" aria-label="{{ $open ? 'Review' : 'View' }} {{ $v->user->displayName() }}">{{ $open ? 'Review' : 'View' }}</a>
        </div>
    @empty
        <div class="card card-body"><x-empty icon="patch-check" title="No {{ $status === 'all' ? '' : $status }} verification requests" /></div>
    @endforelse
    <div class="mt-3">{{ $requests->links() }}</div>
@endsection
