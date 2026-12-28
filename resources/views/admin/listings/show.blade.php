@extends('layouts.app')

@php
    use App\Enums\ListingStatus;
    use App\Models\FoodListing;
    $removable = in_array($listing->status, [ListingStatus::Available, ListingStatus::PartiallyAllocated, ListingStatus::Allocated], true);
    $disputed = $listing->status === ListingStatus::Disputed;
@endphp

@section('title', $listing->title)
@section('header')
    {{ $listing->title }} <x-status :status="$listing->status" class="fs-6 align-middle" />
    @if ($listing->trashed())<span class="badge text-bg-dark fs-6 align-middle">Deleted</span>@endif
@endsection
@section('subheader')
    {{ $listing->category->name }} · by <a href="{{ route('admin.users.show', $listing->donor) }}">{{ $listing->donor->displayName() }}</a> · listed {{ $listing->created_at->format('M j, Y g:i A') }}
@endsection

@section('actions')
    @unless ($listing->trashed())
        @if ($removable)
            <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#removeModal"><i class="bi bi-trash"></i> Remove listing</button>
        @endif
        <button class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#disputeModal">
            <i class="bi bi-exclamation-octagon"></i> {{ $disputed ? 'Resolve dispute' : 'Open dispute' }}
        </button>
    @endunless
    <a href="{{ route('admin.listings.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Listings</a>
@endsection

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card mb-3">
                @if ($listing->images->isNotEmpty())
                    <div class="d-flex flex-wrap gap-2 p-3 border-bottom">
                        @foreach ($listing->images as $img)
                            <a href="{{ $img->url() }}" target="_blank" rel="noopener"><img src="{{ $img->url() }}" alt="{{ $listing->title }} photo {{ $loop->iteration }}" class="rounded border" style="width: 140px; height: 105px; object-fit: cover;"></a>
                        @endforeach
                    </div>
                @endif
                <div class="card-body">
                    @if ($listing->description)<p>{{ $listing->description }}</p>@endif
                    <dl class="row small mb-0">
                        <dt class="col-sm-4">Quantity</dt><dd class="col-sm-8">{{ $listing->quantity_remaining }} of {{ $listing->quantity }} {{ $listing->unit->label() }} remaining</dd>
                        <dt class="col-sm-4">Estimated</dt><dd class="col-sm-8">{{ number_format($listing->estimated_weight_kg, 1) }} kg · {{ number_format($listing->estimated_meals) }} meals</dd>
                        <dt class="col-sm-4">Needs delivery</dt><dd class="col-sm-8">{{ $listing->needs_delivery ? 'Yes' : 'No' }}</dd>
                        <dt class="col-sm-4">Pickup address</dt><dd class="col-sm-8">{{ $listing->pickup_address }}</dd>
                        @if ($listing->pickup_instructions)<dt class="col-sm-4">Instructions</dt><dd class="col-sm-8">{{ $listing->pickup_instructions }}</dd>@endif
                        @if ($listing->claim_window_ends_at)<dt class="col-sm-4">Claim window ends</dt><dd class="col-sm-8">{{ $listing->claim_window_ends_at->format('M j, g:i A') }}</dd>@endif
                        @if ($listing->allocated_at)<dt class="col-sm-4">Allocated</dt><dd class="col-sm-8">{{ $listing->allocated_at->format('M j, g:i A') }}</dd>@endif
                        @if ($listing->trashed())<dt class="col-sm-4">Deleted</dt><dd class="col-sm-8">{{ $listing->deleted_at->format('M j, Y g:i A') }}</dd>@endif
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-shield-check"></i> Food safety</div>
                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-sm-4">Storage</dt><dd class="col-sm-8">{{ $listing->storage_condition->label() }}</dd>
                        <dt class="col-sm-4">Prepared</dt><dd class="col-sm-8">{{ $listing->prepared_at?->format('M j, Y g:i A') ?? '—' }}</dd>
                        <dt class="col-sm-4">Expires</dt><dd class="col-sm-8">{{ $listing->expires_at->format('M j, Y g:i A') }}
                            @if (! $listing->isExpired())<span class="text-muted">(<x-countdown :to="$listing->expires_at" />)</span>@endif</dd>
                        <dt class="col-sm-4">Category shelf limit</dt><dd class="col-sm-8">{{ $listing->category->max_shelf_hours ? $listing->category->max_shelf_hours.' h' : '—' }}</dd>
                        <dt class="col-sm-4">Allergens</dt><dd class="col-sm-8">{{ $listing->allergens ?: 'None declared' }}</dd>
                        <dt class="col-sm-4">Dietary</dt>
                        <dd class="col-sm-8">
                            @forelse ($listing->dietary_tags ?? [] as $tag)
                                <span class="badge pill-off">{{ FoodListing::DIETARY_TAGS[$tag] ?? $tag }}</span>
                            @empty
                                —
                            @endforelse
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header fw-semibold">Pickup location</div>
                {{-- Rendered directly: <x-map>'s @json() call is mis-compiled by Blade (it splits arguments on commas). --}}
                <div class="map map-sm" data-map="{{ json_encode(['center' => [$listing->latitude, $listing->longitude], 'zoom' => 15, 'route' => false,
                    'markers' => [['lat' => $listing->latitude, 'lng' => $listing->longitude, 'type' => 'donor', 'popup' => e($listing->pickup_address)]]]) }}"></div>
            </div>
            <div class="card">
                <div class="card-header fw-semibold">Event timeline</div>
                <div class="card-body">
                    @if ($listing->events->isEmpty())
                        <p class="text-muted small mb-0">No events recorded.</p>
                    @else
                        <ul class="timeline mb-0">
                            @foreach ($listing->events as $e)
                                <li>
                                    <div class="fw-semibold small">{{ $e->label() }}</div>
                                    <div class="small text-muted">{{ $e->actor?->displayName() ?? 'System' }} · {{ $e->created_at?->format('M j, Y g:i A') }}</div>
                                    @if (! empty($e->meta['note']))<div class="small">{{ $e->meta['note'] }}</div>@endif
                                    @if (! empty($e->meta['reason']))<div class="small">{{ $e->meta['reason'] }}</div>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header fw-semibold">Claims ({{ $listing->claims->count() }})</div>
        @if ($listing->claims->isEmpty())
            <div class="card-body"><x-empty icon="bag" title="No claims" /></div>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Recipient</th><th>Requested</th><th>Method</th><th>Priority score</th><th>Distance</th><th>Status</th><th>Claimed</th></tr></thead>
                    <tbody>
                        @foreach ($listing->claims->sortByDesc('priority_score') as $c)
                            <tr>
                                <td><a href="{{ route('admin.users.show', $c->recipient) }}">{{ $c->recipient->displayName() }}</a>
                                    @if ($c->note)<div class="small text-muted">{{ $c->note }}</div>@endif</td>
                                <td>{{ $c->quantity_requested }}</td>
                                <td class="small">{{ $c->fulfillment_method->label() }}</td>
                                <td>{{ $c->priority_score !== null ? number_format($c->priority_score, 2) : '—' }}</td>
                                <td>{{ $c->distance_km !== null ? number_format($c->distance_km, 1).' km' : '—' }}</td>
                                <td><x-status :status="$c->status" /></td>
                                <td class="small text-nowrap">{{ $c->created_at->format('M j, g:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-header fw-semibold">Allocations ({{ $listing->allocations->count() }})</div>
        @if ($listing->allocations->isEmpty())
            <div class="card-body"><x-empty icon="truck" title="No allocations" /></div>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>#</th><th>Recipient</th><th>Qty</th><th>Method</th><th>Rider</th><th>Status</th><th>Pickup deadline</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($listing->allocations as $a)
                            <tr>
                                <td>{{ $a->id }}</td>
                                <td><a href="{{ route('admin.users.show', $a->recipient) }}">{{ $a->recipient->displayName() }}</a></td>
                                <td>{{ $a->quantity }}</td>
                                <td class="small">{{ $a->fulfillment_method->label() }}</td>
                                <td class="small">{{ $a->deliveryTask?->rider?->name ?? '—' }}</td>
                                <td><x-status :status="$a->status" />
                                    @if ($a->cancel_reason)<div class="small text-muted">{{ $a->cancel_reason }}</div>@endif</td>
                                <td class="small text-nowrap">
                                    @if ($a->pickup_deadline && $a->isOpen())<x-countdown :to="$a->pickup_deadline" />
                                    @else {{ $a->pickup_deadline?->format('M j, g:i A') ?? '—' }} @endif
                                </td>
                                <td class="text-end"><a href="{{ route('allocations.show', $a) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @unless ($listing->trashed())
        @if ($removable)
            <div class="modal fade" id="removeModal" tabindex="-1" aria-labelledby="removeModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <form method="POST" action="{{ route('admin.listings.cancel', $listing) }}" class="modal-content" data-confirm="Remove this listing? Pending claims and open allocations will be cancelled.">
                        @csrf
                        <div class="modal-header"><h2 class="modal-title h5" id="removeModalLabel">Remove listing</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                        <div class="modal-body">
                            <p class="small text-muted">Cancels pending claims and allocations that have not been picked up yet. The donor and affected recipients are notified.</p>
                            <x-field name="reason" type="textarea" label="Reason" required maxlength="255" />
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Remove listing</button></div>
                    </form>
                </div>
            </div>
        @endif
        <div class="modal fade" id="disputeModal" tabindex="-1" aria-labelledby="disputeModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('admin.listings.dispute', $listing) }}" class="modal-content">
                    @csrf
                    <input type="hidden" name="action" value="{{ $disputed ? 'resolve' : 'open' }}">
                    <div class="modal-header"><h2 class="modal-title h5" id="disputeModalLabel">{{ $disputed ? 'Resolve dispute' : 'Open dispute' }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            {{ $disputed ? 'The listing returns to the status it had before the dispute was opened.' : 'The listing is marked as disputed until you resolve it.' }}
                        </p>
                        <x-field name="note" type="textarea" label="Note (optional)" maxlength="500" />
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-warning">{{ $disputed ? 'Resolve dispute' : 'Open dispute' }}</button></div>
                </form>
            </div>
        </div>
    @endunless
@endsection
