{{-- Donation tracking: status, map, handover code, chat, rating. Shared by all roles. --}}
@extends('layouts.app')
@php
    $listing = $allocation->listing;
    $task = $allocation->deliveryTask;
    $me = auth()->user();
    $isDonor = $listing->donor_id === $me->id;
    $isRecipient = $allocation->recipient_id === $me->id;
    $isRider = $task?->rider_id === $me->id;
    $status = $allocation->status->value;
    $done = $status === 'completed';
    $phones = $allocation->isParticipant($me);
    $markers = array_values(array_filter([
        ['lat' => $listing->latitude, 'lng' => $listing->longitude, 'type' => 'donor', 'popup' => 'Pickup: '.e($listing->donor->displayName())],
        $allocation->recipient->hasLocation() ? ['lat' => $allocation->recipient->latitude, 'lng' => $allocation->recipient->longitude, 'type' => 'recipient', 'popup' => 'Drop-off: '.e($allocation->recipient->displayName())] : null,
    ]));
    $steps = $allocation->isDelivery()
        ? [['check2', 'Allocated', true], ['person-check', 'Rider assigned', (bool) $task?->accepted_at && $task?->rider_id], ['box-seam', 'Picked up', (bool) $task?->picked_up_at], ['house-heart', 'Delivered', $done]]
        : [['check2', 'Allocated', true], ['clock', 'Ready for pickup', true], ['house-heart', 'Collected', $done]];
@endphp
@section('title', $listing->title)
@section('header', $done ? 'Handover complete' : ($allocation->isDelivery() ? 'Live rescue tracking' : 'Pickup coordination'))
@section('subheader', $listing->title.' · '.$allocation->quantity.' '.$listing->unit->label())
@section('content')
@if ($allocation->isOpen())<span data-live-status="{{ route('live.allocation', $allocation) }}" data-status="{{ $status }}"></span>@endif

@if ($done)
    <div class="card mb-4"><div class="card-body text-center p-4 p-md-5">
        <div class="tick"><i class="bi bi-check-lg"></i></div>
        <h2 class="h3">{{ $isRecipient ? 'Food received' : 'Food delivered' }}</h2>
        <p class="text-muted">{{ $listing->donor->displayName() }} to {{ $allocation->recipient->displayName() }}, confirmed {{ $allocation->completed_at?->format('M j, g:i A') }}.</p>
        <div class="row g-3 justify-content-center mb-4">
            @foreach ([['Meals saved', $allocation->meals_saved], ['Food rescued', $allocation->weight_kg.' kg'], ['CO₂e avoided', $allocation->co2_kg.' kg']] as [$l, $v])
                <div class="col-sm-4 col-lg-3"><div class="panel-sand py-3 text-start"><div class="small text-muted">{{ $l }}</div><div class="stat-value">{{ $v }}</div></div></div>
            @endforeach
        </div>
        <div class="d-flex flex-wrap gap-2 justify-content-center">
            <a class="btn btn-dark-green" href="{{ route($me->dashboardRoute()) }}">Back to home</a>
            <a class="btn btn-outline-secondary" href="{{ route(match ($me->role->value) { 'donor' => 'donor.handovers.index', 'recipient' => 'recipient.claims.index', 'rider' => 'rider.tasks.history', default => 'admin.deliveries.index' }) }}">View history</a>
        </div>
    </div></div>
@endif

<div class="row g-4 track-grid">
    <div class="col-xl-8 track-main">
        @if (! $done)
            <div class="map-wrap mb-3">
                @if ($allocation->isOpen())<span class="map-pill">{{ $allocation->status->label() }}@if ($allocation->pickup_deadline && $status !== 'in_transit') · <x-countdown :to="$allocation->pickup_deadline" expired="overdue" />@endif</span>@endif
                <x-map :markers="$markers" :route="true" class="map map-lg" />
            </div>
            @if ($allocation->isOpen())
                <div class="card mb-4"><div class="card-body"><ol class="steps">
                    @foreach ($steps as [$icon, $label, $ok])<li class="{{ $ok ? 'done' : '' }}"><span class="dot"><i class="bi bi-{{ $icon }}"></i></span>{{ $label }}</li>@endforeach
                </ol></div></div>
            @else
                <div class="alert alert-secondary">This handover is {{ strtolower($allocation->status->label()) }}.</div>
            @endif
        @endif

        <div class="card mb-4"><div class="card-body p-4">
            <dl class="kv">
                <div><dt>Donor</dt><dd>{{ $listing->donor->displayName() }}</dd><div class="small text-muted">{{ $listing->pickup_address }}</div>@if ($phones && $listing->donor->phone)<a class="small" href="tel:{{ $listing->donor->phone }}">{{ $listing->donor->phone }}</a>@endif</div>
                <div><dt>Recipient</dt><dd>{{ $allocation->recipient->displayName() }}</dd><div class="small text-muted">{{ $allocation->recipient->address }}</div>@if ($phones && $allocation->recipient->phone)<a class="small" href="tel:{{ $allocation->recipient->phone }}">{{ $allocation->recipient->phone }}</a>@endif</div>
                @if ($task)<div><dt>Volunteer rider</dt><dd>{{ $task->rider?->name ?? 'Waiting for a rider' }}</dd><x-status :status="$task->status" /></div>@endif
                @if ($allocation->pickup_deadline)<div><dt>Pickup deadline</dt><dd>{{ $allocation->pickup_deadline->format('M j, g:i A') }}</dd></div>@endif
                <div><dt>Storage</dt><dd>{{ $listing->storage_condition->label() }}</dd></div>
                <div><dt>Eat by</dt><dd>{{ $listing->expires_at->format('M j, g:i A') }}</dd></div>
                <div><dt>Allergens</dt><dd>{{ $listing->allergens ?: 'None declared' }}</dd></div>
                <div><dt>Category</dt><dd>{{ $listing->category->name }}</dd></div>
            </dl>
            @if ($listing->pickup_instructions)<div class="panel-sand py-2 px-3 mt-3 small"><strong>Pickup note:</strong> {{ $listing->pickup_instructions }}</div>@endif
        </div></div>

        @foreach ($rateable as $person)
            <div class="card mb-3"><div class="card-body p-4">
                @if (in_array($person->id, $myRatings))
                    <i class="bi bi-check-circle text-primary"></i> You rated {{ $person->displayName() }}.
                @else
                    <form method="POST" action="{{ route('allocations.ratings.store', $allocation) }}">@csrf
                        <input type="hidden" name="ratee_id" value="{{ $person->id }}">
                        <fieldset><legend class="h6">How was {{ $person->displayName() }}? <span class="text-muted small fw-normal">{{ $person->role->label() }}</span></legend>
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                @for ($s = 1; $s <= 5; $s++)
                                    <input type="radio" class="btn-check" name="score" id="r{{ $person->id }}-{{ $s }}" value="{{ $s }}" required>
                                    <label class="btn btn-sm btn-outline-primary" for="r{{ $person->id }}-{{ $s }}">{{ $s }} <i class="bi bi-star-fill"></i></label>
                                @endfor
                            </div></fieldset>
                        <textarea name="comment" class="form-control mb-2" rows="2" aria-label="Comment" placeholder="Add a comment (optional)" maxlength="1000"></textarea>
                        <button class="btn btn-sm btn-primary">Send rating</button>
                    </form>
                @endif
            </div></div>
        @endforeach

        <div class="card mb-4"><div class="card-body p-4">
            <h2 class="h6">History</h2>
            <ul class="timeline small mb-0">
                @foreach ($events as $e)<li><strong>{{ $e->label() }}</strong> @if ($e->actor)by {{ $e->actor->displayName() }}@endif<div class="text-muted">{{ $e->created_at->format('M j, g:i A') }}</div></li>@endforeach
            </ul>
        </div></div>
    </div>

    <div class="col-xl-4 track-side">
        @if ($heldCode)
            <div class="card verify-card mb-4"><div class="card-body p-4">
                <h2 class="h5">{{ $heldCode->purpose->value === 'rider_delivery' ? 'Your delivery code' : 'Your pickup code' }}</h2>
                <p class="small text-muted">Show this to the {{ $heldCode->purpose->value === 'self_pickup' ? 'donor when you collect the food' : ($heldCode->purpose->value === 'rider_pickup' ? 'rider when they collect the food' : 'rider when they bring the food') }}.</p>
                <div class="tab-content mb-3">
                    <div class="tab-pane active" id="code-qr"><div class="qr">{!! $qrSvg !!}</div></div>
                    <div class="tab-pane" id="code-otp"><span class="visually-hidden">{{ $heldCode->code }}</span><div class="otp-boxes py-3" aria-hidden="true">@foreach (str_split($heldCode->code) as $d)<span>{{ $d }}</span>@endforeach</div></div>
                </div>
                <div class="nav nav-pills justify-content-center gap-1 mb-2" role="tablist">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#code-qr" type="button" role="tab">QR code</button>
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#code-otp" type="button" role="tab">6-digit code</button>
                </div>
                <p class="small mb-0">Valid for <x-countdown :to="$heldCode->expires_at" /> &middot; Do not share it before the handover.</p>
            </div></div>
        @endif

        @if ($isDonor && ! $allocation->isDelivery() && $allocation->isOpen())
            <div class="card verify-card mb-4"><div class="card-body p-4">
                <h2 class="h5">Enter verification code</h2>
                <p class="small text-muted">Ask the recipient for their code, or scan their QR with your phone camera.</p>
                <form method="POST" action="{{ route('donor.handovers.confirm', $allocation) }}">@csrf
                    <x-otp-input label="Recipient pickup code" />
                    <button class="btn btn-primary btn-lg w-100">Confirm handover</button>
                </form>
            </div></div>
        @endif
        @if ($isRider && $task && $allocation->isOpen())
            <div class="panel-green mb-4"><h2 class="h6">You are delivering this</h2><a class="btn btn-amber w-100 mt-2" href="{{ route('rider.tasks.show', $task) }}">Open delivery steps</a></div>
        @endif

        <div class="card mb-4" id="messages"><div class="card-body p-4" data-chat="{{ route('live.messages', $allocation) }}" data-last-id="{{ $allocation->messages->last()?->id ?? 0 }}">
            <h2 class="h6">Messages</h2>
            <div class="chat-box mb-2" data-chat-box tabindex="0" aria-label="Messages">
                @forelse ($allocation->messages as $m)
                    <div class="chat-msg {{ $m->sender_id === $me->id ? 'mine' : '' }} rounded-3 p-2 mb-2">
                        <div class="small fw-semibold">{{ $m->sender->displayName() }} <span class="text-muted fw-normal">· {{ $m->created_at->format('M j, g:i A') }}</span></div>
                        <div>{{ $m->body }}</div>
                    </div>
                @empty
                    <div class="text-muted small" data-chat-empty>No messages yet. Use this to agree on pickup details.</div>
                @endforelse
            </div>
            @can('message', $allocation)
                <form method="POST" action="{{ route('allocations.messages.store', $allocation) }}" class="d-flex gap-2 align-items-end">@csrf
                    <textarea name="body" class="form-control" rows="1" maxlength="2000" aria-label="Message" placeholder="Write a message" required></textarea>
                    <button class="btn btn-primary" aria-label="Send"><i class="bi bi-send"></i></button>
                </form>
            @endcan
        </div></div>
        @if ($allocation->isParticipant($me))<a class="btn btn-outline-danger btn-sm" href="{{ route('reports.create', ['allocation' => $allocation->id]) }}"><i class="bi bi-flag"></i> Report a problem</a>@endif
    </div>
</div>
@endsection
