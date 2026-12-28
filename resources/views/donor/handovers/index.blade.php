{{-- Donor handovers: confirm self-pickups by OTP, follow rider pickups. --}}
@extends('layouts.app')

@php($shop = auth()->user()->organization?->type?->value === 'grocery')
@section('title', $shop ? 'Reservations' : 'Pickups')
@section('header', $shop ? 'Verified reservations' : 'Pickups')
@section('subheader', 'Hand food over securely with a one-time code')

@section('content')
    <h2 class="h5 mb-3">Waiting for handover <span class="text-muted small">({{ $open->count() }})</span></h2>
    @if ($open->isEmpty())
        <div class="card mb-4"><div class="card-body"><x-empty icon="qr-code-scan" title="No pickups waiting">When food is allocated, the handover appears here.</x-empty></div></div>
    @else
        <div class="row g-3 mb-4">
            @foreach ($open as $a)
                <div class="col-md-6 col-xxl-4">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <h3 class="h6 mb-0"><a href="{{ route('allocations.show', $a) }}" class="text-decoration-none">{{ $a->listing->title }}</a></h3>
                                <x-status :status="$a->status" />
                            </div>
                            <div class="small text-muted mb-2">{{ $a->quantity }} {{ $a->listing->unit->value }} → {{ $a->recipient->displayName() }}</div>
                            <div class="small mb-3">
                                <i class="bi bi-clock"></i> Pickup deadline:
                                @if ($a->pickup_deadline)<x-countdown :to="$a->pickup_deadline" />@else not set @endif
                            </div>

                            @if (! $a->isDelivery())
                                <form method="POST" action="{{ route('donor.handovers.confirm', $a) }}" class="mt-auto">
                                    @csrf
                                    <div class="small fw-semibold mb-2">Enter the recipient's code</div>
                                    <x-otp-input label="Recipient pickup code" />
                                    <button class="btn btn-primary w-100">Confirm handover</button>
                                    <div class="form-text">Or scan the recipient's QR code with your phone camera.</div>
                                </form>
                            @else
                                <div class="mt-auto small">
                                    <div><i class="bi bi-bicycle"></i> Rider:
                                        @if ($a->deliveryTask?->rider)
                                            <strong>{{ $a->deliveryTask->rider->name }}</strong> · <x-status :status="$a->deliveryTask->status" />
                                        @else
                                            <span class="text-muted">waiting for a volunteer</span>
                                        @endif
                                    </div>
                                    <div class="text-muted mt-1">When the rider arrives, show them your pickup code from the <a href="{{ route('allocations.show', $a) }}">handover page</a>.</div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <h2 class="h5 mb-3">Recent</h2>
    <div class="card">
        @if ($recent->isEmpty())
            <div class="card-body"><x-empty icon="clock-history" title="No completed handovers yet" /></div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Food</th><th>Recipient</th><th>Method</th><th>Status</th><th>Updated</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($recent as $a)
                        <tr>
                            <td>{{ $a->listing->title }}<div class="small text-muted">{{ $a->quantity }} {{ $a->listing->unit->value }}</div></td>
                            <td>{{ $a->recipient->displayName() }}</td>
                            <td class="small">{{ $a->fulfillment_method->label() }}@if ($a->deliveryTask?->rider)<div class="text-muted">{{ $a->deliveryTask->rider->name }}</div>@endif</td>
                            <td><x-status :status="$a->status" /></td>
                            <td class="small">{{ ($a->completed_at ?? $a->updated_at)->format('M j, g:i A') }}</td>
                            <td class="text-end"><a href="{{ route('allocations.show', $a) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
