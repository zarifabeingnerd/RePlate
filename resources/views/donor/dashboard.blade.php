{{-- Donor home. Restaurants see "Good afternoon", grocery donors see the Supershop hub (web reference rows 1 and 3). --}}
@extends('layouts.app')
@php
    $me = auth()->user();
    $shop = $me->organization?->type?->value === 'grocery';
    $greeting = match (true) { now()->hour < 12 => 'Good morning', now()->hour < 17 => 'Good afternoon', default => 'Good evening' };
@endphp
@section('title', 'Home')
@section('header', $shop ? 'Supershop hub' : $greeting.', '.$me->displayName())
@section('subheader', $shop ? $me->displayName().' · reservations, surplus and sustainability at a glance' : 'Your food rescue at a glance')

@section('content')
    <div class="row g-3 mb-4">
        @if ($shop)
            <div class="col-sm-6 col-xl-3"><x-stat label="Open reservations" :value="$stats['pending_handovers']" hint="Waiting for handover" /></div>
            <div class="col-sm-6 col-xl-3"><x-stat label="Active listings" :value="$stats['listings_active']" hint="Open for requests" /></div>
            <div class="col-sm-6 col-xl-3"><x-stat label="Meals saved" :value="number_format($stats['meals'])" :hint="number_format($stats['co2'], 1).' kg CO₂e avoided'" /></div>
        @else
            <div class="col-sm-6 col-xl-4"><x-stat label="Meals saved" :value="number_format($stats['meals']).' meals'" :hint="number_format($stats['kg'], 1).' kg rescued · '.number_format($stats['co2'], 1).' kg CO₂e avoided'" /></div>
            <div class="col-sm-6 col-xl-4"><x-stat label="Active listings" :value="$stats['listings_active'].' '.\Illuminate\Support\Str::plural('listing', $stats['listings_active'])" :hint="$stats['pending_handovers'].' waiting for handover'" /></div>
        @endif
        <div class="col-sm-12 col-xl-{{ $shop ? 3 : 4 }}"><div class="card h-100"><div class="card-body d-flex flex-column align-items-center justify-content-center gap-2">
            <a href="{{ route('donor.listings.create') }}" class="btn btn-amber btn-lg"><i class="bi bi-plus-lg"></i> New food listing</a>
            <a href="{{ route('donor.listings.bulk') }}" class="small">List several items at once</a>
        </div></div></div>
    </div>

    @if ($shop)
        <div class="row g-3 mb-4">
            <div class="col-md-6"><div class="card h-100"><div class="card-body p-4">
                <h2 class="h5"><i class="bi bi-calendar-check text-coral"></i> Manage reservations</h2>
                <p class="text-muted">Confirm pickups with the recipient's code and follow volunteer collections.</p>
                <a href="{{ route('donor.handovers.index') }}" class="btn btn-amber">Open reservations</a>
            </div></div></div>
            <div class="col-md-6"><div class="card h-100"><div class="card-body p-4">
                <h2 class="h5"><i class="bi bi-bar-chart text-primary"></i> CSR & sustainability report</h2>
                <p class="text-muted">Meals, weight and CO₂e by period, with a verifiable PDF certificate.</p>
                <a href="{{ route('donor.impact') }}" class="btn btn-outline-primary">View report</a>
            </div></div></div>
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">Active listings</h2>
        <a href="{{ route('donor.listings.index') }}" class="small">All listings</a>
    </div>
    @if ($active->isEmpty())
        <div class="card mb-4"><div class="card-body"><x-empty icon="basket" title="No active listings">List surplus food to offer it to verified recipients near you.</x-empty></div></div>
    @else
        <div class="row g-3 mb-4">
            @foreach ($active as $listing)
                @php($listing->setRelation('donor', $me))
                <div class="col-sm-6 col-xl-4"><x-listing-card :listing="$listing" :href="route('donor.listings.show', $listing)" :photo="false" />
                    @if ($listing->pending_claims_count)<div class="small text-amber mt-1"><i class="bi bi-hand-index"></i> {{ $listing->pending_claims_count }} {{ \Illuminate\Support\Str::plural('request', $listing->pending_claims_count) }} waiting</div>@endif
                </div>
            @endforeach
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xl-7"><div class="card h-100">
            <div class="card-header d-flex justify-content-between"><strong>{{ $shop ? 'Open reservations' : 'Upcoming pickups' }}</strong><a href="{{ route('donor.handovers.index') }}" class="small">See all</a></div>
            @forelse ($handovers as $a)
                <a class="d-flex justify-content-between align-items-center gap-3 px-3 py-3 border-bottom text-decoration-none text-reset" href="{{ route('allocations.show', $a) }}">
                    <span><span class="fw-semibold d-block">{{ $a->listing->title }}</span><span class="small text-muted">{{ $a->quantity }} {{ $a->listing->unit->value }} for {{ $a->recipient->displayName() }}@if ($a->deliveryTask?->rider) · rider {{ $a->deliveryTask->rider->name }}@endif</span></span>
                    <span class="text-end small flex-shrink-0"><x-status :status="$a->status" />@if ($a->pickup_deadline)<span class="d-block mt-1"><x-countdown :to="$a->pickup_deadline" expired="Overdue" /></span>@endif</span>
                </a>
            @empty
                <div class="card-body"><x-empty icon="qr-code-scan" title="No pickups waiting">Allocated food appears here until it is handed over.</x-empty></div>
            @endforelse
        </div></div>
        <div class="col-xl-5"><div class="card h-100">
            <div class="card-header d-flex justify-content-between"><strong>Meals saved per month</strong><a href="{{ route('donor.impact') }}" class="small">Full impact</a></div>
            <div class="card-body"><x-bar-chart :labels="$series['labels']" :values="$series['meals']" suffix=" meals" /></div>
        </div></div>
    </div>
@endsection
