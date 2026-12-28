@extends('layouts.app')

@php
    use App\Enums\AllocationStatus;
    $cancellableStatuses = [AllocationStatus::AwaitingPickup, AllocationStatus::AwaitingRider, AllocationStatus::RiderAssigned];
@endphp

@section('title', 'History')
@section('header', 'History')
@section('subheader', 'Every request you made and the food you received.')
@section('actions')
    <a href="{{ route('recipient.listings.index') }}" class="btn btn-coral"><i class="bi bi-geo-alt"></i> Find food</a>
@endsection

@section('content')
    <div class="card">
        @if ($claims->isEmpty())
            <div class="card-body"><x-empty icon="bag" title="You have not claimed any food yet">Browse nearby listings to make your first claim.</x-empty></div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Food</th>
                            <th>Requested</th>
                            <th>Granted</th>
                            <th>Method</th>
                            <th>Claim</th>
                            <th>Pickup / delivery</th>
                            <th>Dates</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($claims as $claim)
                            @php
                                $listing = $claim->listing;
                                $a = $claim->allocation;
                                $canCancel = $claim->isPending() || ($a && in_array($a->status, $cancellableStatuses, true));
                            @endphp
                            <tr>
                                <td>
                                    @if ($listing && ! $listing->trashed())
                                        <a href="{{ route('recipient.listings.show', $listing) }}" class="fw-semibold">{{ $listing->title }}</a>
                                    @else
                                        <span class="fw-semibold">{{ $listing?->title ?? 'Removed listing' }}</span>
                                    @endif
                                    <div class="small text-muted">{{ $listing?->donor?->displayName() }}@if ($listing?->category) · {{ $listing->category->name }}@endif</div>
                                </td>
                                <td class="text-nowrap">{{ $claim->quantity_requested }} {{ $listing?->unit->value }}</td>
                                <td class="text-nowrap">{{ $a ? $a->quantity.' '.$listing?->unit->value : '—' }}</td>
                                <td class="small">{{ ($a?->fulfillment_method ?? $claim->fulfillment_method)->label() }}</td>
                                <td><x-status :status="$claim->status" /></td>
                                <td>
                                    @if ($a)
                                        <x-status :status="$a->status" />
                                        @if ($a->isOpen() && $a->pickup_deadline)
                                            <div class="small">by <x-countdown :to="$a->pickup_deadline" expired="Overdue" /></div>
                                        @endif
                                        @if ($a->isDelivery() && $a->deliveryTask?->rider)
                                            <div class="small text-muted">Rider: {{ $a->deliveryTask->rider->name }}</div>
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="small text-nowrap">
                                    <div>Requested {{ $claim->created_at->format('M j, g:i A') }}</div>
                                    @if ($claim->decided_at)<div class="text-muted">Decided {{ $claim->decided_at->format('M j, g:i A') }}</div>@endif
                                    @if ($a?->completed_at)<div class="text-success">Received {{ $a->completed_at->format('M j, g:i A') }}</div>@endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($a)
                                        <a href="{{ route('allocations.show', $a) }}" class="btn btn-sm btn-outline-primary">View</a>
                                    @endif
                                    @if ($canCancel)
                                        <form method="POST" action="{{ route('recipient.claims.cancel', $claim) }}" class="d-inline" data-confirm="Cancel this claim? The food goes back to other recipients.">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-danger">Cancel</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $claims->links() }}</div>
@endsection
