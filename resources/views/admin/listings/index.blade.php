@extends('layouts.app')

@php($current = request('status'))

@section('title', 'Listings')
@section('header', 'Listings')
@section('subheader', 'Every food listing on the platform, including removed ones')

@section('content')
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <ul class="nav nav-pills flex-wrap">
            <li class="nav-item"><a class="nav-link {{ ! $current ? 'active' : '' }}" href="{{ route('admin.listings.index', array_filter(['q' => request('q')])) }}">All <span class="badge text-bg-light">{{ $counts->sum() }}</span></a></li>
            @foreach (\App\Enums\ListingStatus::cases() as $s)
                <li class="nav-item">
                    <a class="nav-link {{ $current === $s->value ? 'active' : '' }}" href="{{ route('admin.listings.index', array_filter(['status' => $s->value, 'q' => request('q')])) }}">
                        {{ $s->label() }} <span class="badge text-bg-light">{{ $counts[$s->value] ?? 0 }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <form method="GET" action="{{ route('admin.listings.index') }}" class="d-flex gap-2">
            @if ($current)<input type="hidden" name="status" value="{{ $current }}">@endif
            <input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search title" aria-label="Search title">
            <button class="btn btn-primary"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <div class="card">
        @if ($listings->isEmpty())
            <div class="card-body"><x-empty icon="basket" title="No listings found" /></div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Title</th><th>Donor</th><th>Category</th><th>Remaining / qty</th><th>Status</th><th class="text-center">Claims</th><th class="text-center">Allocations</th><th>Expires</th><th>Created</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($listings as $l)
                            <tr class="{{ $l->trashed() ? 'table-secondary' : '' }}">
                                <td>
                                    <a href="{{ route('admin.listings.show', $l) }}" class="fw-semibold">{{ $l->title }}</a>
                                    @if ($l->trashed())<span class="badge text-bg-dark ms-1">Deleted</span>@endif
                                </td>
                                <td class="small"><a href="{{ route('admin.users.show', $l->donor) }}">{{ $l->donor->displayName() }}</a></td>
                                <td class="small">{{ $l->category->name }}</td>
                                <td class="small text-nowrap">{{ $l->quantity_remaining }} / {{ $l->quantity }} {{ $l->unit->value }}</td>
                                <td><x-status :status="$l->status" /></td>
                                <td class="text-center">{{ $l->claims_count }}</td>
                                <td class="text-center">{{ $l->allocations_count }}</td>
                                <td class="small text-nowrap">
                                    @if (in_array($l->status, \App\Models\FoodListing::CLAIMABLE, true))
                                        <x-countdown :to="$l->expires_at" />
                                    @else
                                        {{ $l->expires_at->format('M j, g:i A') }}
                                    @endif
                                </td>
                                <td class="small text-nowrap">{{ $l->created_at->format('M j, Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $listings->links() }}</div>
@endsection
