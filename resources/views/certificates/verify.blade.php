@extends('layouts.guest')
@section('title', 'Verify certificate')
@section('width', '640px')
@section('content')
<div class="card shadow-sm"><div class="card-body p-4 text-center">
    @if ($certificate)
        <i class="bi bi-patch-check-fill text-success display-5"></i>
        <h1 class="h4 mt-2">Valid RePlate impact certificate</h1>
        <p class="mb-1"><strong>{{ $certificate->user->displayName() }}</strong></p>
        <p class="text-muted">{{ $certificate->period_start->format('M j, Y') }} – {{ $certificate->period_end->format('M j, Y') }}</p>
        <div class="row g-2">
            <div class="col"><div class="stat-value">{{ number_format($certificate->meals_saved) }}</div><div class="small text-muted">meals</div></div>
            <div class="col"><div class="stat-value">{{ number_format($certificate->weight_kg, 1) }}</div><div class="small text-muted">kg rescued</div></div>
            <div class="col"><div class="stat-value">{{ number_format($certificate->co2_kg, 1) }}</div><div class="small text-muted">kg CO₂e</div></div>
            <div class="col"><div class="stat-value">{{ $certificate->donations_count }}</div><div class="small text-muted">donations</div></div>
        </div>
        <p class="small text-muted mt-3 mb-0">Code {{ $certificate->code }} · issued {{ $certificate->created_at->format('M j, Y') }}</p>
    @else
        <i class="bi bi-x-octagon text-danger display-5"></i>
        <h1 class="h4 mt-2">Certificate not found</h1>
        <p class="text-muted mb-0">No certificate matches code “{{ $code }}”.</p>
    @endif
</div></div>
@endsection
