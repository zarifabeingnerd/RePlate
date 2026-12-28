{{-- One open task with accept/decline. Expects $task. --}}
@php($a = $task->allocation)
@php($listing = $a->listing)
<div class="card h-100">
    <div class="card-body">
        <div class="eyebrow accent mb-1">New request</div>
        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
            <h3 class="h6 mb-0"><a href="{{ route('rider.tasks.show', $task) }}">{{ $listing->title }}</a></h3>
            <span class="badge pill-off text-nowrap">{{ $a->quantity }} {{ $listing->unit->value }}</span>
        </div>
        <div class="small mb-2">
            <div><i class="bi bi-shop text-primary"></i> {{ $listing->donor->displayName() }} <span class="text-muted">· {{ $listing->pickup_address }}</span></div>
            <div><i class="bi bi-house-heart" style="color:#ed7445"></i> {{ $a->recipient->displayName() }}</div>
        </div>
        <div class="small d-flex flex-wrap gap-3 mb-3">
            <span title="Distance from you to pickup"><i class="bi bi-geo"></i> {{ $task->pickup_distance_km !== null ? round($task->pickup_distance_km, 1).' km away' : 'distance unknown' }}</span>
            <span title="Pickup to drop-off"><i class="bi bi-signpost-split"></i> {{ $task->distance_km !== null ? round($task->distance_km, 1).' km trip' : '—' }}</span>
            @if ($a->pickup_deadline)
                <span><i class="bi bi-alarm"></i> Pick up within <x-countdown :to="$a->pickup_deadline" expired="Deadline passed" /></span>
            @endif
            <span><i class="bi bi-thermometer-half"></i> {{ $listing->storage_condition?->label() }}</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('rider.tasks.accept', $task) }}">
                @csrf
                <button class="btn btn-sm btn-amber">Accept</button>
            </form>
            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#decline-{{ $task->id }}" aria-expanded="false">Decline</button>
            <a href="{{ route('rider.tasks.show', $task) }}" class="btn btn-sm btn-link">Details</a>
        </div>
        <div class="collapse mt-2" id="decline-{{ $task->id }}">
            <form method="POST" action="{{ route('rider.tasks.reject', $task) }}" class="d-flex gap-2">
                @csrf
                <input type="text" name="reason" class="form-control form-control-sm" maxlength="255" placeholder="Reason (optional)" aria-label="Reason for declining">
                <button class="btn btn-sm btn-outline-danger text-nowrap">Decline task</button>
            </form>
        </div>
    </div>
</div>
