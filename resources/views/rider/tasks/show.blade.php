@extends('layouts.app')

@php
    use App\Enums\TaskStatus;

    $a = $task->allocation;
    $listing = $a->listing;
    $donor = $listing->donor;
    $recipient = $a->recipient;
    $status = $task->status;
    $mine = auth()->id() === $task->rider_id;
    $otpLength = (int) config('replate.otp.length');
    $donorPhone = $donor->organization?->phone ?? $donor->phone;
    $recipientPhone = $recipient->organization?->phone ?? $recipient->phone;
    $recipientAddress = $recipient->address ?? $recipient->organization?->address;
    $hasRiderLocation = $profile?->current_latitude !== null && $profile?->current_longitude !== null;

    $markers = [
        ['lat' => $listing->latitude, 'lng' => $listing->longitude, 'type' => 'donor',
         'popup' => '<strong>Pickup</strong><br>'.e($donor->displayName()).'<br>'.e($listing->pickup_address)],
        ['lat' => $recipient->latitude, 'lng' => $recipient->longitude, 'type' => 'recipient',
         'popup' => '<strong>Drop-off</strong><br>'.e($recipient->displayName()).($recipientAddress ? '<br>'.e($recipientAddress) : '')],
    ];
    if ($hasRiderLocation) {
        $markers[] = ['lat' => $profile->current_latitude, 'lng' => $profile->current_longitude, 'type' => 'rider', 'popup' => 'You'];
    }

    $osm = fn ($lat1, $lng1, $lat2, $lng2) => ($lat1 !== null && $lng1 !== null && $lat2 !== null && $lng2 !== null)
        ? 'https://www.openstreetmap.org/directions?route='.$lat1.','.$lng1.';'.$lat2.','.$lng2
        : null;
    $toPickup = $hasRiderLocation ? $osm($profile->current_latitude, $profile->current_longitude, $listing->latitude, $listing->longitude) : null;
    $pickupToDrop = $osm($listing->latitude, $listing->longitude, $recipient->latitude, $recipient->longitude);

    $steps = [
        ['label' => 'Accepted', 'at' => $task->accepted_at, 'done' => in_array($status, [TaskStatus::Accepted, TaskStatus::PickedUp, TaskStatus::Delivered], true)],
        ['label' => 'Picked up', 'at' => $task->picked_up_at, 'done' => in_array($status, [TaskStatus::PickedUp, TaskStatus::Delivered], true)],
        ['label' => 'Delivered', 'at' => $task->delivered_at, 'done' => $status === TaskStatus::Delivered],
    ];
@endphp

@section('title', 'Task #'.$task->id)
@section('header', match (true) { $status === TaskStatus::Open => 'Delivery request', $status === TaskStatus::Accepted && $mine => 'Navigate to pickup', $status === TaskStatus::PickedUp && $mine => 'Heading to drop-off', $status === TaskStatus::Delivered => 'Delivery complete', default => 'Delivery' })
@section('subheader')
    {{ $listing->title }} · {{ $a->quantity }} {{ $listing->unit->value }} · <x-status :status="$status" />
@endsection
@section('actions')
    <a href="{{ route('rider.tasks.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Tasks</a>
    @if ($mine)
        <a href="{{ route('allocations.show', $a) }}" class="btn btn-outline-primary"><i class="bi bi-chat-dots"></i> Messages & details</a>
        <a href="{{ route('reports.create', ['allocation' => $a->id]) }}" class="btn btn-outline-danger"><i class="bi bi-flag"></i> Report a problem</a>
    @endif
@endsection

@section('content')
    {{-- Step tracker --}}
    @if ($status === TaskStatus::Cancelled)
        <div class="alert alert-secondary">This task was cancelled.</div>
    @else
        <div class="card mb-4"><div class="card-body"><ol class="steps">
            @foreach ($steps as $i => $step)<li class="{{ $step['done'] ? 'done' : '' }}"><span class="dot"><i class="bi bi-{{ ['check2', 'box-seam', 'house-heart'][$i] }}"></i></span>{{ $step['label'] }}<div class="fw-normal text-muted">{{ $step['at']?->format('g:i A') ?? 'Not yet' }}</div></li>@endforeach
        </ol></div></div>
    @endif

    <div class="row g-4 task-grid">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-body p-2"><x-map id="task-map" :markers="$markers" :route="true" /></div>
                <div class="card-footer bg-transparent small d-flex flex-wrap gap-3 justify-content-between">
                    <span>
                        <span class="me-2"><i class="bi bi-circle-fill" style="color:#41704b"></i> Pickup</span>
                        <span class="me-2"><i class="bi bi-circle-fill" style="color:#ed7445"></i> Drop-off</span>
                        @if ($hasRiderLocation)<span><i class="bi bi-circle-fill" style="color:#2b4f7a"></i> You</span>@endif
                    </span>
                    <span>Trip: {{ $task->distance_km !== null ? round($task->distance_km, 1).' km' : '—' }}</span>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-shop text-primary"></i> Pickup</h2></div>
                        <div class="card-body small">
                            <div class="fw-semibold">{{ $donor->displayName() }}</div>
                            <div class="mb-2">{{ $listing->pickup_address }}</div>
                            @if ($mine && $donorPhone)
                                <div class="mb-2"><i class="bi bi-telephone"></i> <a href="tel:{{ $donorPhone }}">{{ $donorPhone }}</a></div>
                            @endif
                            @if ($listing->pickup_instructions)
                                <div class="text-muted mb-2"><i class="bi bi-info-circle"></i> {{ $listing->pickup_instructions }}</div>
                            @endif
                            @if ($a->pickup_deadline)
                                <div class="mb-2"><i class="bi bi-alarm"></i> Pick up by {{ $a->pickup_deadline->format('g:i A') }}
                                    @if (in_array($status, [TaskStatus::Open, TaskStatus::Accepted], true))(<x-countdown :to="$a->pickup_deadline" expired="overdue" />)@endif
                                </div>
                            @endif
                            @if ($toPickup)
                                <a href="{{ $toPickup }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="bi bi-sign-turn-right"></i> Directions to pickup</a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-house-heart" style="color:#ed7445"></i> Drop-off</h2></div>
                        <div class="card-body small">
                            <div class="fw-semibold">{{ $recipient->displayName() }}</div>
                            <div class="mb-2">{{ $recipientAddress ?? 'Address not provided' }}</div>
                            @if ($mine && $recipientPhone)
                                <div class="mb-2"><i class="bi bi-telephone"></i> <a href="tel:{{ $recipientPhone }}">{{ $recipientPhone }}</a></div>
                            @endif
                            @if ($pickupToDrop)
                                <a href="{{ $pickupToDrop }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="bi bi-sign-turn-right"></i> Directions pickup → drop-off</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @unless ($mine)
                <p class="small text-muted">Contact phone numbers are shown once you accept the task.</p>
            @endunless

            <div class="card mb-4">
                <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-shield-check text-primary"></i> Food safety</h2></div>
                <div class="card-body">
                    <p class="small mb-2"><strong>{{ $a->quantity }} {{ $listing->unit->label() }}</strong> of {{ $listing->category->name }}</p>
                    @include('recipient.partials.food-safety', ['listing' => $listing])
                </div>
            </div>
        </div>

        <div class="col-lg-5 task-next">
            <div class="card position-sticky" style="top: 20px;">
                <div class="card-header"><h2 class="h6 mb-0">Next step</h2></div>
                <div class="card-body">
                    @if ($status === TaskStatus::Open)
                        <p class="small">Accepting commits you to collect this food before the pickup deadline. You can hold up to {{ \App\Services\DeliveryService::MAX_ACTIVE_TASKS }} active tasks.</p>
                        <form method="POST" action="{{ route('rider.tasks.accept', $task) }}" class="mb-3">
                            @csrf
                            <button class="btn btn-amber btn-lg w-100">Accept delivery</button>
                        </form>
                        <form method="POST" action="{{ route('rider.tasks.reject', $task) }}">
                            @csrf
                            <x-field name="reason" label="Reason for declining (optional)" maxlength="255" />
                            <button class="btn btn-outline-secondary w-100">Decline</button>
                        </form>

                    @elseif ($status === TaskStatus::Accepted && $mine)
                        <h3 class="h6">1. Confirm pickup</h3>
                        <p class="small">Ask the donor for their {{ $otpLength }}-digit pickup code and enter it below.</p>
                        <form method="POST" action="{{ route('rider.tasks.pickup', $task) }}" class="mb-3">
                            @csrf
                            <x-otp-input label="Donor pickup code" />
                            <button class="btn btn-amber btn-lg w-100"> Confirm pickup</button>
                        </form>
                        <p class="small text-muted"><i class="bi bi-qr-code-scan"></i> Instead of typing, you can scan the donor's QR code with your phone camera and confirm on the page that opens.</p>
                        <hr>
                        <form method="POST" action="{{ route('rider.tasks.reject', $task) }}" data-confirm="Hand this task back? Another rider will be asked to take it.">
                            @csrf
                            <x-field name="reason" label="Can't make it? Reason (optional)" maxlength="255" />
                            <button class="btn btn-outline-danger w-100">Hand back task</button>
                        </form>

                    @elseif ($status === TaskStatus::PickedUp && $mine)
                        <h3 class="h6">2. Confirm delivery</h3>
                        <p class="small">Ask the recipient for their {{ $otpLength }}-digit delivery code and enter it below.</p>
                        <form method="POST" action="{{ route('rider.tasks.deliver', $task) }}" class="mb-3">
                            @csrf
                            <x-otp-input label="Recipient delivery code" />
                            <button class="btn btn-amber btn-lg w-100"> Confirm delivery</button>
                        </form>
                        <p class="small text-muted mb-0"><i class="bi bi-qr-code-scan"></i> Instead of typing, you can scan the recipient's QR code with your phone camera and confirm on the page that opens.</p>

                    @elseif ($status === TaskStatus::Delivered)
                        <div class="text-center">
                            <div class="tick"><i class="bi bi-check-lg"></i></div>
                            <p class="fw-semibold mt-2 mb-1">Delivered {{ $task->delivered_at?->format('M j, g:i A') }}</p>
                            <p class="small text-muted mb-0">+{{ $task->points_awarded }} points earned.</p>
                        </div>

                    @elseif ($status === TaskStatus::Cancelled)
                        <p class="small text-muted mb-0">No further action is needed.</p>

                    @else
                        <p class="small text-muted mb-0">This task is assigned to {{ $task->rider?->name ?? 'another rider' }}.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
