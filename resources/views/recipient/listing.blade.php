@extends('layouts.app')

@php
    use App\Enums\AllocationStatus;
    use App\Enums\FulfillmentMethod;

    $user = auth()->user();
    $profile = $user->recipientProfile;
    $deliveryOnly = $listing->needs_delivery || ($profile && ! $profile->can_self_pickup);
    $mealsPerUnit = $listing->mealsPerUnit();
    $maxByCapacity = $mealsPerUnit > 0 ? (int) floor($capacityLeft / $mealsPerUnit) : $listing->quantity_remaining;
    $maxQty = max(1, min($listing->quantity_remaining, $maxByCapacity));
    $allocation = $myClaim?->allocation;
    $cancellable = $myClaim && ($myClaim->isPending() || ($allocation && in_array($allocation->status, [
        AllocationStatus::AwaitingPickup, AllocationStatus::AwaitingRider, AllocationStatus::RiderAssigned,
    ], true)));
    $markers = [[
        'lat' => $listing->latitude, 'lng' => $listing->longitude, 'type' => 'donor',
        'popup' => '<strong>'.e($listing->donor->displayName()).'</strong><br>'.e($listing->pickup_address),
    ]];
    if ($user->hasLocation()) {
        $markers[] = ['lat' => $user->latitude, 'lng' => $user->longitude, 'type' => 'me', 'popup' => 'You'];
    }
@endphp

@section('title', $listing->title)
@section('header', $listing->title)
@section('subheader')
    {{ $listing->category->name }} · listed {{ $listing->created_at->diffForHumans() }}
@endsection
@section('actions')
    <a href="{{ route('recipient.listings.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    <a href="{{ route('reports.create', ['listing' => $listing->id]) }}" class="btn btn-outline-danger"><i class="bi bi-flag"></i> Report</a>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-lg-7">
            {{-- Images --}}
            <div class="card mb-4">
                @if ($listing->images->isNotEmpty())
                    <div id="listing-images" class="carousel slide">
                        <div class="carousel-inner rounded-top">
                            @foreach ($listing->images as $img)
                                <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                                    <img src="{{ $img->url() }}" class="d-block w-100" style="max-height: 360px; object-fit: cover;" alt="{{ $listing->title }} photo {{ $loop->iteration }}">
                                </div>
                            @endforeach
                        </div>
                        @if ($listing->images->count() > 1)
                            <button class="carousel-control-prev" type="button" data-bs-target="#listing-images" data-bs-slide="prev"><span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Previous</span></button>
                            <button class="carousel-control-next" type="button" data-bs-target="#listing-images" data-bs-slide="next"><span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Next</span></button>
                        @endif
                    </div>
                @else
                    <img src="/images/food-placeholder.svg" class="d-block w-100 rounded-top" style="height: 300px; object-fit: cover;" alt="">
                @endif
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                        <x-status :status="$listing->status" />
                        @if ($listing->needs_delivery)<span class="badge pill-info"><i class="bi bi-bicycle"></i> Rider delivery</span>@endif
                    </div>
                    @if ($listing->description)<p class="mb-3">{{ $listing->description }}</p>@endif
                    <div class="row g-3 small">
                        <div class="col-sm-4">
                            <div class="text-muted">Remaining</div>
                            <div class="fs-5 fw-semibold">{{ $listing->quantity_remaining }} <span class="fs-6 fw-normal">/ {{ $listing->quantity }} {{ $listing->unit->value }}</span></div>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-muted">Expires in</div>
                            <div class="fs-5 fw-semibold"><x-countdown :to="$listing->expires_at" /></div>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-muted">Distance</div>
                            <div class="fs-5 fw-semibold">{{ $distance !== null ? round($distance, 1).' km' : '—' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Donor --}}
            <div class="card mb-4">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Donor</div>
                        <div class="fw-semibold">{{ $listing->donor->displayName() }}</div>
                    </div>
                    <div class="text-end">
                        @if ($donorRating !== null)
                            <i class="bi bi-star-fill text-warning"></i> <strong>{{ number_format($donorRating, 1) }}</strong> <span class="small text-muted">/ 5</span>
                        @else
                            <span class="small text-muted">No ratings yet</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Food safety --}}
            <div class="card mb-4">
                <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-shield-check text-primary"></i> Food safety</h2></div>
                <div class="card-body">
                    @include('recipient.partials.food-safety', ['listing' => $listing])
                </div>
            </div>

            {{-- Pickup --}}
            <div class="card mb-4">
                <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-geo-alt text-primary"></i> Pickup location</h2></div>
                <div class="card-body">
                    <p class="mb-1">{{ $listing->pickup_address }}</p>
                    @if ($listing->pickup_instructions)
                        <p class="small text-muted mb-3"><i class="bi bi-info-circle"></i> {{ $listing->pickup_instructions }}</p>
                    @endif
                    <x-map :markers="$markers" class="map map-sm" />
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card position-sticky" style="top: 20px;">
                <div class="card-header"><h2 class="h6 mb-0">Claim this food</h2></div>
                <div class="card-body">
                    @if ($myClaim)
                        <p class="mb-2">You requested <strong>{{ $myClaim->quantity_requested }} {{ $listing->unit->value }}</strong> ({{ $myClaim->fulfillment_method->label() }}).</p>
                        <p class="mb-2">Request status: <x-status :status="$myClaim->status" /></p>
                        @if ($allocation)
                            <p class="mb-2">Granted: <strong>{{ $allocation->quantity }} {{ $listing->unit->value }}</strong> · <x-status :status="$allocation->status" /></p>
                            @if ($allocation->pickup_deadline && $allocation->isOpen())
                                <p class="small mb-3">Pickup deadline <x-countdown :to="$allocation->pickup_deadline" expired="Overdue" /></p>
                            @endif
                            <a href="{{ route('allocations.show', $allocation) }}" class="btn btn-primary w-100 mb-2"><i class="bi bi-qr-code"></i> View pickup code & details</a>
                        @elseif ($myClaim->isPending() && $listing->inClaimWindow())
                            <div class="alert alert-info small">Allocation happens when the fair-share window closes: <x-countdown :to="$listing->claim_window_ends_at" expired="shortly" /></div>
                        @endif
                        @if ($cancellable)
                            <form method="POST" action="{{ route('recipient.claims.cancel', $myClaim) }}" data-confirm="Cancel your claim? The food goes back to other recipients.">
                                @csrf
                                <button class="btn btn-outline-danger w-100">Cancel claim</button>
                            </form>
                        @endif
                    @elseif (! $listing->isClaimable())
                        <x-empty icon="x-circle" title="This listing can no longer be claimed">
                            {{ $listing->isExpired() ? 'The food has expired.' : 'It is '.strtolower($listing->status->label()).'.' }}
                        </x-empty>
                    @elseif (! $user->can('claim', $listing))
                        <div class="alert alert-warning small mb-0">Only verified, active recipient accounts can claim food. <a href="{{ route('account.status') }}">Check your verification status</a>.</div>
                    @elseif ($capacityLeft <= 0)
                        <div class="alert alert-warning small mb-0">You have reached your daily capacity. You can claim more tomorrow.</div>
                    @else
                        @if ($listing->inClaimWindow())
                            <div class="alert alert-info small">
                                <i class="bi bi-hourglass-split"></i> Fair-share window: requests are collected until
                                the timer ends (<x-countdown :to="$listing->claim_window_ends_at" expired="now" />). They are then allocated by need, distance and fairness.
                                {{ $pendingCount }} {{ \Illuminate\Support\Str::plural('request', $pendingCount) }} so far.
                            </div>
                        @else
                            <div class="alert alert-success small"><i class="bi bi-lightning"></i> Claims are allocated instantly.</div>
                        @endif

                        <p class="small text-muted">
                            Your remaining capacity today: <strong>{{ $capacityLeft }} meals</strong>.
                            @if ($mealsPerUnit > 0)
                                1 {{ \Illuminate\Support\Str::singular($listing->unit->value) }} ≈ {{ rtrim(rtrim(number_format($mealsPerUnit, 2), '0'), '.') }} meals.
                            @endif
                        </p>

                        <form method="POST" action="{{ route('recipient.claims.store', $listing) }}">
                            @csrf
                            <x-field name="quantity" type="number" :label="'Quantity ('.$listing->unit->label().')'" :value="1" min="1" :max="$maxQty" required
                                     :help="'Up to '.$maxQty.' with your capacity ('.$listing->quantity_remaining.' left).'" />

                            <div class="mb-3">
                                <span class="form-label d-block">How will this be collected?</span>
                                @if ($deliveryOnly)
                                    <input type="hidden" name="fulfillment_method" value="{{ FulfillmentMethod::RiderDelivery->value }}">
                                    <div class="alert alert-secondary small mb-0">
                                        <i class="bi bi-bicycle"></i> Rider delivery is required
                                        {{ $listing->needs_delivery ? 'because the donor asked for this food to be delivered.' : 'because your profile says you cannot pick up yourself.' }}
                                    </div>
                                @else
                                    <div class="d-grid gap-2">
                                    @foreach ([[FulfillmentMethod::SelfPickup, 'person-walking', 'We will collect it', 'Go to the donor and show your code.'], [FulfillmentMethod::RiderDelivery, 'bicycle', 'Ask for a volunteer', 'A rider brings it to your address.']] as [$m, $icon, $label, $desc])
                                        <label class="option plain"><input type="radio" name="fulfillment_method" value="{{ $m->value }}" @checked(old('fulfillment_method', FulfillmentMethod::SelfPickup->value) === $m->value)><span class="box p-3 border">
                                            <span class="d-flex gap-3 align-items-center"><span class="icon-dot soft"><i class="bi bi-{{ $icon }}"></i></span><span><span class="d-block fw-semibold">{{ $label }}</span><span class="small text-muted">{{ $desc }}</span></span></span></span></label>
                                    @endforeach
                                    </div>
                                    @error('fulfillment_method')<div class="text-danger small">{{ $message }}</div>@enderror
                                @endif
                            </div>

                            <x-field name="note" type="textarea" label="Note to donor (optional)" maxlength="500" rows="2" />

                            <button class="btn btn-coral btn-lg w-100"> {{ $listing->inClaimWindow() ? 'Request food' : 'Claim now' }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
