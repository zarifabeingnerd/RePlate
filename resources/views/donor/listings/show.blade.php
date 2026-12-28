{{-- Donor view of one listing. --}}
@extends('layouts.app')

@php
    $claimable = $listing->isClaimable();
    $pendingClaims = $listing->claims->filter->isPending();
    $canEdit = $claimable && $listing->allocations->isEmpty();
    $canCancel = ! in_array($listing->status, [\App\Enums\ListingStatus::Completed, \App\Enums\ListingStatus::Cancelled, \App\Enums\ListingStatus::Expired], true);
    $markers = [['lat' => $listing->latitude, 'lng' => $listing->longitude, 'type' => 'donor', 'popup' => e($listing->title).'<br>'.e($listing->pickup_address)]];
    foreach ($matches as $m) {
        $markers[] = ['lat' => $m['user']->latitude, 'lng' => $m['user']->longitude, 'type' => 'recipient', 'popup' => e($m['user']->displayName()).' · '.round($m['distance_km'], 1).' km'];
    }
@endphp

@section('title', $listing->title)
@section('header', $listing->title)
@section('subheader')
    {{ $listing->category->name }} · listed {{ $listing->created_at->diffForHumans() }} · <x-status :status="$listing->status" />
@endsection

@section('actions')
    @if ($canEdit)
        <a href="{{ route('donor.listings.edit', $listing) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Edit</a>
    @endif
    <a href="{{ route('reports.create', ['listing' => $listing->id]) }}" class="btn btn-outline-secondary"><i class="bi bi-flag"></i> Report a problem</a>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            @if ($listing->images->isNotEmpty())
                <div class="d-flex flex-wrap gap-2 mb-4">
                    @foreach ($listing->images as $img)
                        <a href="{{ $img->url() }}" target="_blank" rel="noopener"><img src="{{ $img->url() }}" alt="{{ $listing->title }}" class="rounded border" style="width: 160px; height: 120px; object-fit: cover;"></a>
                    @endforeach
                </div>
            @endif

            <div class="card mb-4">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-4"><div class="text-muted small">Remaining</div><div class="fs-5 fw-semibold">{{ $listing->quantity_remaining }} / {{ $listing->quantity }} {{ $listing->unit->value }}</div></div>
                        <div class="col-sm-4"><div class="text-muted small">Expires</div><div class="fs-5 fw-semibold">
                            @if ($claimable)<x-countdown :to="$listing->expires_at" />@else{{ $listing->expires_at->format('M j, g:i A') }}@endif
                        </div></div>
                        <div class="col-sm-4"><div class="text-muted small">Fulfilment</div><div class="fw-semibold">{{ $listing->needs_delivery ? 'Rider delivery requested' : 'Recipient picks up' }}</div></div>
                    </div>
                    @if ($listing->description)<p class="mt-3 mb-0">{{ $listing->description }}</p>@endif
                </div>
            </div>

            @if ($claimable)
                <div class="panel-sand mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            @if ($listing->inClaimWindow())
                                <i class="bi bi-hourglass-split text-info"></i> Fair-share claim window closes <x-countdown :to="$listing->claim_window_ends_at" expired="now" />.
                                <div class="small text-muted">Claims are collected and allocated by priority when the window closes.</div>
                            @elseif ($listing->claim_window_ends_at)
                                <i class="bi bi-lightning text-info"></i> Claim window closed — new claims are allocated instantly.
                            @else
                                <i class="bi bi-hourglass text-info"></i> The claim window opens with the first claim.
                            @endif
                            <div class="small">{{ $pendingClaims->count() }} pending {{ \Illuminate\Support\Str::plural('claim', $pendingClaims->count()) }}</div>
                        </div>
                        @if ($pendingClaims->isNotEmpty())
                            <form method="POST" action="{{ route('donor.listings.allocate', $listing) }}" data-confirm="Close the claim window and allocate pending claims by priority now?">
                                @csrf
                                <button class="btn btn-amber"><i class="bi bi-diagram-3"></i> Allocate now</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif

            @if ($matches->isNotEmpty())
                <h2 class="h5 mb-3">Best matches nearby</h2>
                <div class="row g-3 mb-4">
                    @foreach ($matches->take(4) as $m)
                        <div class="col-md-6"><div class="card h-100" @if ($loop->first) style="--bs-card-border-color: var(--rp-green)" @endif><div class="card-body">
                            <div class="d-flex justify-content-between gap-2"><strong>{{ $m['user']->displayName() }}</strong>@if ($loop->first)<span class="badge pill-ok">Best match</span>@endif</div>
                            <div class="small text-muted">{{ $m['user']->organization?->type->label() ?? 'Individual' }} · {{ number_format($m['distance_km'], 1) }} km away · match score {{ number_format($m['score'], 0) }}</div>
                        </div></div></div>
                    @endforeach
                    <div class="col-12 small text-muted">They were notified when you published. Food goes to those who request it, ranked by need, distance and fairness.</div>
                </div>
            @endif

            <div class="card mb-4">
                <div class="card-header"><strong>Claims</strong> <span class="text-muted small">({{ $listing->claims->count() }})</span></div>
                @if ($listing->claims->isEmpty())
                    <div class="card-body"><x-empty icon="hand-index" title="No claims yet">Nearby recipients have been notified.</x-empty></div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light"><tr><th>Recipient</th><th>Qty</th><th>Method</th><th>Status</th><th class="text-end">Priority</th><th class="text-end">Distance</th></tr></thead>
                            <tbody>
                            @foreach ($listing->claims->sortByDesc('priority_score') as $claim)
                                <tr>
                                    <td>{{ $claim->recipient->displayName() }}@if ($claim->note)<div class="small text-muted">{{ $claim->note }}</div>@endif</td>
                                    <td>{{ $claim->quantity_requested }}</td>
                                    <td class="small">{{ $claim->fulfillment_method->label() }}</td>
                                    <td><x-status :status="$claim->status" /></td>
                                    <td class="text-end">{{ $claim->priority_score !== null ? number_format($claim->priority_score, 1) : '—' }}</td>
                                    <td class="text-end">{{ $claim->distance_km !== null ? number_format($claim->distance_km, 1).' km' : '—' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card mb-4">
                <div class="card-header"><strong>Allocations</strong> <span class="text-muted small">({{ $listing->allocations->count() }})</span></div>
                @if ($listing->allocations->isEmpty())
                    <div class="card-body"><x-empty icon="diagram-3" title="Nothing allocated yet" /></div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>Recipient</th><th>Qty</th><th>Method</th><th>Status</th><th>Pickup deadline</th><th>Rider</th><th></th></tr></thead>
                            <tbody>
                            @foreach ($listing->allocations as $a)
                                <tr>
                                    <td>{{ $a->recipient->displayName() }}</td>
                                    <td>{{ $a->quantity }}</td>
                                    <td class="small">{{ $a->fulfillment_method->label() }}</td>
                                    <td><x-status :status="$a->status" /></td>
                                    <td class="small text-nowrap">
                                        @if ($a->pickup_deadline && $a->isOpen())<x-countdown :to="$a->pickup_deadline" />
                                        @elseif ($a->pickup_deadline){{ $a->pickup_deadline->format('M j, g:i A') }}
                                        @else — @endif
                                    </td>
                                    <td class="small">{{ $a->deliveryTask?->rider?->name ?? ($a->isDelivery() ? 'Not assigned' : '—') }}</td>
                                    <td class="text-end"><a href="{{ route('allocations.show', $a) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><strong><i class="bi bi-shield-check"></i> Food safety</strong></div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><div class="small text-muted">Storage</div>{{ $listing->storage_condition->label() }}</li>
                    <li class="list-group-item"><div class="small text-muted">Prepared</div>{{ $listing->prepared_at?->format('M j, g:i A') ?? 'Not specified' }}</li>
                    <li class="list-group-item"><div class="small text-muted">Safe until</div>{{ $listing->expires_at->format('M j, g:i A') }}
                        @if (! $listing->isExpired())<span class="small">(<x-countdown :to="$listing->expires_at" />)</span>@endif
                    </li>
                    @if ($listing->category->max_shelf_hours)
                        <li class="list-group-item"><div class="small text-muted">Category guidance</div>Consume within {{ $listing->category->max_shelf_hours }} h of preparation</li>
                    @endif
                    <li class="list-group-item"><div class="small text-muted">Allergens</div>
                        @if ($listing->allergens)<span class="text-danger"><i class="bi bi-exclamation-triangle"></i> {{ $listing->allergens }}</span>@else None declared @endif
                    </li>
                    <li class="list-group-item"><div class="small text-muted">Dietary</div>
                        @forelse ($listing->dietary_tags ?? [] as $tag)
                            <span class="badge pill-off">{{ \App\Models\FoodListing::DIETARY_TAGS[$tag] ?? $tag }}</span>
                        @empty — @endforelse
                    </li>
                </ul>
            </div>

            <div class="card mb-4">
                <div class="card-header"><strong>Pickup</strong></div>
                <div class="card-body">
                    <div>{{ $listing->pickup_address }}</div>
                    @if ($listing->pickup_instructions)<div class="small text-muted mt-1">{{ $listing->pickup_instructions }}</div>@endif
                    <x-map :markers="$markers" class="map map-sm mt-3" :zoom="14" />
                </div>
            </div>

            @if ($canCancel)
                <div class="card mb-4 border-danger-subtle">
                    <div class="card-body">
                        <form method="POST" action="{{ route('donor.listings.cancel', $listing) }}" data-confirm="Cancel this listing? Pending claims will be cancelled and unpicked allocations released.">
                            @csrf
                            <label for="cancel-reason" class="form-label small">Cancel listing</label>
                            <input id="cancel-reason" name="reason" maxlength="255" class="form-control form-control-sm mb-2" placeholder="Reason (optional)">
                            <button class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-x-circle"></i> Cancel listing</button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><strong>Timeline</strong></div>
                <div class="card-body">
                    @if ($listing->events->isEmpty())
                        <div class="text-muted small">No events yet.</div>
                    @else
                        <ul class="timeline mb-0">
                            @foreach ($listing->events as $event)
                                <li>
                                    <div class="fw-semibold">{{ $event->label() }}</div>
                                    <div class="small text-muted">{{ $event->actor?->displayName() ?? 'System' }} · {{ $event->created_at->format('M j, g:i A') }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
