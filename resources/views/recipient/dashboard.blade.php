@extends('layouts.app')

@section('title', 'Home')
@section('header', auth()->user()->displayName())
@section('subheader', 'Find surplus food near you and track what you have claimed.')

@section('content')
    @php($user = auth()->user())
    @php($dailyCapacity = (int) ($user->recipientProfile?->daily_capacity ?? 0))

    @unless ($user->hasLocation())
        <div class="alert alert-warning">
            <i class="bi bi-geo-alt"></i> You have not saved a location yet, so distances and nearby matches cannot be calculated.
            <a href="{{ route('profile.edit') }}" class="alert-link">Add your location in your profile</a>.
        </div>
    @endunless

    {{-- The reference shows an "emergency food request" banner. The backend has no such
         request, so this banner opens a real filter instead: food that must be used soon. --}}
    <div class="panel-blush d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><strong class="text-coral"><i class="bi bi-lightning-charge"></i> Need food right now?</strong><div class="small">Food close to its safe-until time is allocated instantly, with no waiting window.</div></div>
        <a class="btn btn-coral" href="{{ route('recipient.listings.index', ['sort' => 'expiry', 'expires_within' => 2]) }}">Show food available now</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-4"><x-stat label="Capacity left today" :value="$capacityLeft.' meals'" tone="primary" :hint="'of '.$dailyCapacity.' per day'" /></div>
        <div class="col-sm-4"><x-stat label="On the way or to collect" :value="$stats['open_allocations'].' open'" tone="coral" :hint="$stats['pending_claims'].' '.\Illuminate\Support\Str::plural('request', $stats['pending_claims']).' waiting'" /></div>
        <div class="col-sm-4"><x-stat label="Received so far" :value="number_format($stats['meals']).' meals'" tone="primary" :hint="number_format($stats['donations']).' donations · '.number_format($stats['kg'], 1).' kg'" /></div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">Nearby listings</h2>
        <a href="{{ route('recipient.listings.index') }}" class="small">See all <i class="bi bi-arrow-right"></i></a>
    </div>
    @if ($nearby->isEmpty())
        <div class="card"><div class="card-body"><x-empty icon="geo-alt" title="No food available nearby right now">We will notify you when a donor near you lists food.</x-empty></div></div>
    @else
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3 mb-4">
            @foreach ($nearby as $l)
                <div class="col"><x-listing-card :listing="$l" :href="route('recipient.listings.show', $l)" /></div>
            @endforeach
        </div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><h2 class="h6 mb-0">Open pickups & deliveries</h2></div>
                @if ($open->isEmpty())
                    <div class="card-body"><x-empty icon="truck" title="No open pickups">Allocated food you still need to collect will appear here.</x-empty></div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($open as $a)
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <a href="{{ route('allocations.show', $a) }}" class="fw-semibold">{{ $a->listing->title }}</a>
                                        <div class="small text-muted">{{ $a->listing->donor->displayName() }} · {{ $a->quantity }} {{ $a->listing->unit->value }}</div>
                                        <div class="small">
                                            <i class="bi bi-{{ $a->isDelivery() ? 'bicycle' : 'person-walking' }}"></i> {{ $a->fulfillment_method->label() }}
                                            @if ($a->isDelivery())
                                                · Rider: {{ $a->deliveryTask?->rider?->name ?? 'not assigned yet' }}
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-end small">
                                        <x-status :status="$a->status" />
                                        @if ($a->pickup_deadline)
                                            <div class="mt-1">Deadline <x-countdown :to="$a->pickup_deadline" expired="Overdue" /></div>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><h2 class="h6 mb-0">Waiting for allocation</h2></div>
                @if ($pending->isEmpty())
                    <div class="card-body"><x-empty icon="hourglass" title="No pending requests" /></div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($pending as $c)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <a href="{{ route('recipient.listings.show', $c->listing) }}" class="fw-semibold">{{ $c->listing->title }}</a>
                                    <div class="small text-muted">Requested {{ $c->quantity_requested }} {{ $c->listing->unit->value }}
                                        @if ($c->listing->inClaimWindow())· decided <x-countdown :to="$c->listing->claim_window_ends_at" expired="now" />@endif
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('recipient.claims.cancel', $c) }}" data-confirm="Cancel this request?">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">Cancel</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

@endsection
