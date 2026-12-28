@extends('layouts.app')

@php($tabs = ['open' => 'Open', 'failed' => 'Failed / cancelled', 'completed' => 'Completed', 'all' => 'All'])

@section('title', 'Pickups & deliveries')
@section('header', 'Pickups & deliveries')
@section('subheader', 'Monitor allocations in progress and intervene when something is stuck')

@section('content')
    <ul class="nav nav-pills mb-3">
        @foreach ($tabs as $key => $label)
            <li class="nav-item"><a class="nav-link {{ $scope === $key ? 'active' : '' }}" href="{{ route('admin.deliveries.index', ['scope' => $key]) }}">{{ $label }}</a></li>
        @endforeach
    </ul>

    <div class="card">
        @if ($allocations->isEmpty())
            <div class="card-body"><x-empty icon="truck" title="No allocations in this view" /></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Listing</th><th>Donor</th><th>Recipient</th><th>Method</th><th>Rider</th><th>Status</th><th>Pickup deadline</th><th>Created</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($allocations as $a)
                            <tr>
                                <td>{{ $a->id }}</td>
                                <td><a href="{{ route('admin.listings.show', $a->listing) }}">{{ \Illuminate\Support\Str::limit($a->listing->title, 40) }}</a>
                                    <div class="small text-muted">{{ $a->quantity }} {{ $a->listing->unit->value }}</div></td>
                                <td class="small"><a href="{{ route('admin.users.show', $a->listing->donor) }}">{{ $a->listing->donor->displayName() }}</a></td>
                                <td class="small"><a href="{{ route('admin.users.show', $a->recipient) }}">{{ $a->recipient->displayName() }}</a></td>
                                <td class="small">{{ $a->fulfillment_method->label() }}</td>
                                <td class="small">
                                    @if ($a->deliveryTask?->rider)
                                        <a href="{{ route('admin.users.show', $a->deliveryTask->rider) }}">{{ $a->deliveryTask->rider->name }}</a>
                                    @elseif ($a->isDelivery())
                                        <span class="text-muted">Unassigned</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td><x-status :status="$a->status" />
                                    @if ($a->cancel_reason)<div class="small text-muted">{{ \Illuminate\Support\Str::limit($a->cancel_reason, 60) }}</div>@endif</td>
                                <td class="small text-nowrap">
                                    @if ($a->pickup_deadline && $a->isOpen())<x-countdown :to="$a->pickup_deadline" />
                                    @else {{ $a->pickup_deadline?->format('M j, g:i A') ?? '—' }} @endif
                                </td>
                                <td class="small text-nowrap">{{ $a->created_at->format('M j, g:i A') }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('allocations.show', $a) }}" class="btn btn-sm btn-outline-primary">Open</a>
                                        @if ($a->isOpen())
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#cancel-{{ $a->id }}" aria-expanded="false" aria-controls="cancel-{{ $a->id }}">Cancel</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @if ($a->isOpen())
                                <tr class="collapse" id="cancel-{{ $a->id }}">
                                    <td colspan="10" class="bg-light">
                                        <form method="POST" action="{{ route('admin.deliveries.cancel', $a) }}" class="d-flex flex-wrap gap-2 align-items-center" data-confirm="Cancel allocation #{{ $a->id }}?">
                                            @csrf
                                            <label class="small fw-semibold" for="reason-{{ $a->id }}">Cancellation reason</label>
                                            <input id="reason-{{ $a->id }}" name="reason" class="form-control form-control-sm flex-grow-1" style="max-width: 480px" required maxlength="255">
                                            <button class="btn btn-sm btn-danger">Cancel allocation</button>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $allocations->links() }}</div>
@endsection
