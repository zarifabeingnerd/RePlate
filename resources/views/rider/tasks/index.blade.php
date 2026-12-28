@extends('layouts.app')

@php
    $max = \App\Services\DeliveryService::MAX_ACTIVE_TASKS;
    $markers = $available->map(fn ($t) => [
        'lat' => $t->allocation->listing->latitude,
        'lng' => $t->allocation->listing->longitude,
        'type' => 'donor',
        'popup' => '<strong>'.e($t->allocation->listing->title).'</strong><br>'.e($t->allocation->listing->donor->displayName())
            .'<br><a href="'.e(route('rider.tasks.show', $t)).'">View task</a>',
    ])->values()->all();
    $center = null;
    foreach ($food as $l) {
        $markers[] = ['lat' => $l->latitude, 'lng' => $l->longitude, 'type' => 'me', 'popup' => '<strong>'.e($l->title).'</strong><br>'.e($l->donor->displayName()).'<br>Waiting for a recipient'];
    }
    if ($profile?->current_latitude !== null && $profile?->current_longitude !== null) {
        $center = [$profile->current_latitude, $profile->current_longitude];
        $markers[] = ['lat' => $profile->current_latitude, 'lng' => $profile->current_longitude, 'type' => 'rider', 'popup' => 'You'];
    } elseif (auth()->user()->hasLocation()) {
        $center = [auth()->user()->latitude, auth()->user()->longitude];
    }
@endphp

@section('title', 'Tasks')
@section('header', 'Delivery tasks')
@section('subheader', 'Accept nearby pickups and deliver them before the deadline.')
@section('actions')
    <a href="{{ route('rider.tasks.history') }}" class="btn btn-outline-secondary"><i class="bi bi-clock-history"></i> History</a>
@endsection

@section('content')
    @include('rider.partials.availability', ['profile' => $profile])

    <div data-live-region="@include('rider.partials.version', ['tasks' => $mine->concat($available)])">
    <div class="alert alert-light border small">
        <i class="bi bi-info-circle"></i> You can hold up to <strong>{{ $max }}</strong> active tasks at once
        (you have {{ $mine->count() }}). Finish or hand back a task to accept another.
    </div>

    <h2 class="h5 mb-3">My active tasks</h2>
    <div class="card mb-4">
        @if ($mine->isEmpty())
            <div class="card-body"><x-empty icon="bicycle" title="No active tasks" /></div>
        @else
            <div class="list-group list-group-flush">
                @foreach ($mine as $task)
                    @include('rider.partials.active-task', ['task' => $task])
                @endforeach
            </div>
        @endif
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">Ready to deliver</h2>
        <span class="small text-muted">Within {{ $profile?->service_radius_km ?: config('replate.matching.rider_radius_km') }} km</span>
    </div>

    @if ($available->isEmpty())
        <div class="card mb-4"><div class="card-body"><x-empty icon="geo" title="No open tasks nearby right now">A task opens when a recipient is given food that needs delivery. Stay online to be notified.</x-empty></div></div>
    @else
        <div class="row row-cols-1 row-cols-md-2 g-3 mb-4">
            @foreach ($available as $task)
                <div class="col">@include('rider.partials.available-task', ['task' => $task])</div>
            @endforeach
        </div>
    @endif

    <h2 class="h5 mb-3" id="food">New food nearby <span class="text-muted fw-normal">({{ $food->count() }})</span></h2>
    @include('rider.partials.nearby-food')

    @if ($available->isNotEmpty() || $food->isNotEmpty())
        <div class="card mt-4">
            <div class="card-body p-2"><x-map id="tasks-map" :markers="$markers" :center="$center" :zoom="12" /></div>
            <div class="card-footer bg-transparent small text-muted">
                <span class="me-3"><i class="bi bi-circle-fill" style="color:#41704b"></i> Ready to deliver</span>
                <span class="me-3"><i class="bi bi-circle-fill" style="color:#e4a34e"></i> New food</span>
                <span><i class="bi bi-circle-fill" style="color:#2b4f7a"></i> You</span>
            </div>
        </div>
    @endif
    </div>
@endsection
