{{-- One of the rider's own active tasks. Expects $task. --}}
@php($a = $task->allocation)
@php($listing = $a->listing)
<a href="{{ route('rider.tasks.show', $task) }}" class="list-group-item list-group-item-action">
    <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
            <div class="fw-semibold">{{ $listing->title }} <span class="small text-muted fw-normal">· {{ $a->quantity }} {{ $listing->unit->value }}</span></div>
            <div class="small">
                @if ($task->status->value === 'accepted')
                    <i class="bi bi-shop text-primary"></i> Pick up from {{ $listing->donor->displayName() }} — {{ $listing->pickup_address }}
                @else
                    <i class="bi bi-house-heart" style="color:#ed7445"></i> Deliver to {{ $a->recipient->displayName() }} — {{ $a->recipient->address ?? $a->recipient->organization?->address }}
                @endif
            </div>
        </div>
        <div class="text-end small text-nowrap">
            <x-status :status="$task->status" />
            @if ($task->status->value === 'accepted' && $a->pickup_deadline)
                <div class="mt-1"><x-countdown :to="$a->pickup_deadline" expired="Overdue" /></div>
            @endif
        </div>
    </div>
</a>
