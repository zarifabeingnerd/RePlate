@extends('layouts.app')
@section('title', 'Notifications')
@section('header', 'Notifications')
@section('actions')
    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-outline-primary btn-sm"><i class="bi bi-check2-all"></i> Mark all read</button></form>
@endsection
@section('content')
<div class="card"><div class="list-group list-group-flush">
    @forelse ($notifications as $n)
        <a href="{{ route('notifications.open', $n->id) }}" class="list-group-item list-group-item-action d-flex gap-3 {{ $n->read_at ? '' : 'bg-green-soft' }}">
            <i class="bi bi-{{ $n->data['icon'] ?? 'bell' }} fs-5 text-primary"></i>
            <div class="flex-grow-1">
                <div class="fw-semibold">{{ $n->data['title'] ?? '' }}</div>
                <div class="small">{{ $n->data['body'] ?? '' }}</div>
            </div>
            <div class="small text-muted text-nowrap">{{ $n->created_at->diffForHumans() }}</div>
        </a>
    @empty
        <x-empty icon="bell" title="No notifications yet" />
    @endforelse
</div></div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
