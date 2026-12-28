@extends('layouts.app')

@section('title', 'Home')
@section('header', 'Hi, '.\Illuminate\Support\Str::before(auth()->user()->name, ' '))
@section('subheader', 'Pick up surplus food and deliver it to people who need it.')

@section('content')
    @php($rider = auth()->user())
    @include('rider.partials.availability', ['profile' => $rider->riderProfile])

    <div data-live-region="@include('rider.partials.version', ['tasks' => $active->concat($available)])">
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><x-stat label="Deliveries" :value="number_format($stats['deliveries'])" :hint="$stats['active'].' of '.\App\Services\DeliveryService::MAX_ACTIVE_TASKS.' active slots used'" /></div>
        <div class="col-6 col-xl-3"><x-stat label="Meals delivered" :value="number_format($stats['meals'])" tone="primary" /></div>
        <div class="col-6 col-xl-3"><x-stat label="Distance ridden" :value="number_format($stats['km'], 1).' km'" /></div>
        <div class="col-6 col-xl-3"><x-stat label="Points" :value="number_format($stats['points'])" tone="amber" /></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header"><h2 class="h6 mb-0">My active tasks</h2></div>
                @if ($active->isEmpty())
                    <div class="card-body"><x-empty icon="bicycle" title="No active tasks">Accept a task to start delivering.</x-empty></div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($active as $task)
                            @include('rider.partials.active-task', ['task' => $task])
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0">Badges earned</h2>
                    <a href="{{ route('rider.rewards') }}" class="small">All rewards</a>
                </div>
                <div class="card-body">
                    @forelse ($rider->badges as $badge)
                        <span class="badge pill-off p-2 me-1 mb-1" title="{{ $badge->description }}">
                            <i class="bi bi-{{ $badge->icon ?: 'award' }} text-primary"></i> {{ $badge->name }}
                        </span>
                    @empty
                        <p class="text-muted small mb-0">No badges yet. Complete deliveries to earn your first one.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 mb-0">Ready to deliver</h2>
                <a href="{{ route('rider.tasks.index') }}" class="small">See all <i class="bi bi-arrow-right"></i></a>
            </div>
            @forelse ($available as $task)
                <div class="mb-3">@include('rider.partials.available-task', ['task' => $task])</div>
            @empty
                <div class="card"><div class="card-body"><x-empty icon="geo" title="No open tasks nearby">A task opens when a recipient is given food that needs delivery.</x-empty></div></div>
            @endforelse

            <div class="d-flex justify-content-between align-items-center mt-4 mb-2">
                <h2 class="h6 mb-0">New food nearby <span class="text-muted fw-normal">({{ $food->count() }})</span></h2>
                @if ($food->count() > 5)<a href="{{ route('rider.tasks.index') }}#food" class="small">See all <i class="bi bi-arrow-right"></i></a>@endif
            </div>
            @include('rider.partials.nearby-food', ['food' => $food->take(5)])
        </div>
    </div>
    </div>
@endsection
