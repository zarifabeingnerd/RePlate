@extends('layouts.app')

@section('title', 'Food near you')
@section('header', 'Food near you')
@section('subheader')
    <span data-live-count>{{ $listings->count() }}</span> listings within {{ $filters['radius'] }} km · updates every 30 seconds
@endsection

@php
    $view = request('view') === 'map' ? 'map' : 'list';
    $query = request()->query();
    $markers = $listings->map(fn ($l) => [
        'lat' => $l->latitude,
        'lng' => $l->longitude,
        'type' => 'donor',
        'popup' => '<strong>'.e($l->title).'</strong><br>'.e($l->quantity_remaining.' '.$l->unit->label()).' · '.e($l->donor->displayName())
            .'<br><a href="'.e(route('recipient.listings.show', $l)).'">View &amp; claim</a>',
    ])->values()->all();
    if (auth()->user()->hasLocation()) {
        $markers[] = ['lat' => auth()->user()->latitude, 'lng' => auth()->user()->longitude, 'type' => 'me', 'popup' => 'You'];
    }
@endphp

@section('actions')
    <div class="btn-group" role="group" aria-label="Display mode">
        <a href="{{ route('recipient.listings.index', array_merge($query, ['view' => 'list'])) }}" class="btn btn-outline-primary {{ $view === 'list' ? 'active' : '' }}"><i class="bi bi-grid"></i> List</a>
        <a href="{{ route('recipient.listings.index', array_merge($query, ['view' => 'map'])) }}" class="btn btn-outline-primary {{ $view === 'map' ? 'active' : '' }}"><i class="bi bi-map"></i> Map</a>
    </div>
@endsection

@section('content')
    @unless (auth()->user()->hasLocation())
        <div class="alert alert-warning">
            <i class="bi bi-geo-alt"></i> Save your location to see distances and only nearby food.
            <a href="{{ route('profile.edit') }}" class="alert-link">Update profile</a>.
        </div>
    @endunless

    <form method="GET" action="{{ route('recipient.listings.index') }}" class="card mb-4">
        <input type="hidden" name="view" value="{{ $view }}">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label small" for="f-q">Search</label>
                    <input id="f-q" type="search" name="q" class="form-control" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Rice, bread, curry…">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small" for="f-category">Category</label>
                    <select id="f-category" name="category" class="form-select">
                        <option value="">All</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected((string) ($filters['category'] ?? '') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small" for="f-sort">Sort by</label>
                    <select id="f-sort" name="sort" class="form-select">
                        @foreach (['distance' => 'Nearest', 'expiry' => 'Expiring soonest', 'quantity' => 'Most quantity', 'newest' => 'Newest'] as $k => $v)
                            <option value="{{ $k }}" @selected(($filters['sort'] ?? 'distance') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small" for="f-radius">Radius (km)</label>
                    <input id="f-radius" type="number" name="radius" class="form-control" min="1" max="50" step="1" value="{{ $filters['radius'] }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small" for="f-min_qty">Min. quantity</label>
                    <input id="f-min_qty" type="number" name="min_qty" class="form-control" min="1" value="{{ $filters['min_qty'] ?? '' }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small" for="f-expires_within">Expires within (hours)</label>
                    <input id="f-expires_within" type="number" name="expires_within" class="form-control" min="1" max="72" value="{{ $filters['expires_within'] ?? '' }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small" for="f-dietary">Dietary</label>
                    <select id="f-dietary" name="dietary" class="form-select">
                        <option value="">Any</option>
                        @foreach (\App\Models\FoodListing::DIETARY_TAGS as $k => $v)
                            <option value="{{ $k }}" @selected(($filters['dietary'] ?? '') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small" for="f-delivery">Delivery</label>
                    <select id="f-delivery" name="delivery" class="form-select">
                        <option value="">Any</option>
                        <option value="yes" @selected(($filters['delivery'] ?? '') === 'yes')>Rider delivery required</option>
                        <option value="no" @selected(($filters['delivery'] ?? '') === 'no')>Self-pickup possible</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 d-flex align-items-end gap-2">
                    <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> Apply</button>
                    <a href="{{ route('recipient.listings.index', ['view' => $view]) }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </div>
    </form>

    <div data-live-listings="{{ route('recipient.listings.live', request()->query()) }}" data-map-target="#browse-map">
        @if ($view === 'map')
            <div class="card mb-4">
                <div class="card-body p-2">
                    <x-map id="browse-map" :markers="$markers" :center="$center[0] !== null ? $center : null" :zoom="12" />
                </div>
                <div class="card-footer bg-transparent small text-muted">
                    <span class="me-3"><i class="bi bi-circle-fill" style="color:#41704b"></i> Food listing</span>
                    <span><i class="bi bi-circle-fill" style="color:#e4a34e"></i> You</span>
                </div>
            </div>
        @endif

        @if ($listings->isEmpty())
            <div class="card"><div class="card-body">
                <x-empty icon="search" title="No food matches these filters">Try a larger radius or remove some filters.</x-empty>
            </div></div>
        @elseif ($view === 'list')
            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3">
                @foreach ($listings as $l)
                    <div class="col"><x-listing-card :listing="$l" :href="route('recipient.listings.show', $l)" /></div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
