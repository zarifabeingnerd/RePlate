{{-- Donation history and tracking. --}}
@extends('layouts.app')

@section('title', 'Listings')
@section('header', 'Listings')
@section('subheader', 'Track every listing from publish to handover')
@section('actions')
    <a href="{{ route('donor.listings.bulk') }}" class="btn btn-outline-primary order-1">Bulk listing</a>
    <a href="{{ route('donor.listings.create') }}" class="btn btn-amber"><i class="bi bi-plus-lg"></i> New food listing</a>
@endsection

@section('content')
    @php($current = request('status'))
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <ul class="nav nav-pills flex-wrap gap-1">
            <li class="nav-item"><a class="nav-link py-1 {{ $current ? '' : 'active' }}" href="{{ route('donor.listings.index', array_filter(['q' => request('q')])) }}">All</a></li>
            @foreach (\App\Enums\ListingStatus::options() as $value => $label)
                <li class="nav-item"><a class="nav-link py-1 {{ $current === $value ? 'active' : '' }}" href="{{ route('donor.listings.index', array_filter(['status' => $value, 'q' => request('q')])) }}">{{ $label }}</a></li>
            @endforeach
        </ul>
        <form method="GET" action="{{ route('donor.listings.index') }}" class="d-flex gap-2" role="search">
            @if ($current)<input type="hidden" name="status" value="{{ $current }}">@endif
            <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search by title" aria-label="Search by title">
            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <div class="card">
        @if ($listings->isEmpty())
            <div class="card-body"><x-empty icon="list-ul" title="No donations found">
                @if ($current || request('q'))<a href="{{ route('donor.listings.index') }}">Clear filters</a>@else<a href="{{ route('donor.listings.create') }}">Create your first donation</a>@endif
            </x-empty></div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr><th>Food</th><th>Status</th><th>Remaining</th><th>Expiry</th><th class="text-center">Pending claims</th><th class="text-end">Meals saved</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($listings as $listing)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($cover = $listing->coverUrl())
                                        <img src="{{ $cover }}" alt="" class="rounded" style="width: 44px; height: 44px; object-fit: cover;">
                                    @else
                                        <img src="/images/food-placeholder.svg" alt="" class="rounded" style="width: 44px; height: 44px; object-fit: cover;">
                                    @endif
                                    <div>
                                        <a href="{{ route('donor.listings.show', $listing) }}" class="fw-semibold text-decoration-none">{{ $listing->title }}</a>
                                        <div class="small text-muted">{{ $listing->category->name }} · {{ $listing->created_at->format('M j, g:i A') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><x-status :status="$listing->status" /></td>
                            <td class="text-nowrap">{{ $listing->quantity_remaining }} / {{ $listing->quantity }} {{ $listing->unit->value }}</td>
                            <td class="small text-nowrap">
                                @if (in_array($listing->status, \App\Models\FoodListing::CLAIMABLE, true))
                                    <x-countdown :to="$listing->expires_at" />
                                @else
                                    {{ $listing->expires_at->format('M j, g:i A') }}
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($listing->pending_claims_count)<span class="badge pill-wait">{{ $listing->pending_claims_count }}</span>@else<span class="text-muted">0</span>@endif
                            </td>
                            <td class="text-end">{{ number_format((int) $listing->meals_saved) }}</td>
                            <td class="text-end"><a href="{{ route('donor.listings.show', $listing) }}" class="btn btn-sm btn-outline-primary">Details</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $listings->links() }}</div>
@endsection
