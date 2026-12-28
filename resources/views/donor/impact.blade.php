{{-- Donor impact analytics and certificates. --}}
@extends('layouts.app')

@php($shop = auth()->user()->organization?->type?->value === 'grocery')
@section('title', $shop ? 'CSR report' : 'Your impact')
@section('header', $shop ? 'CSR & sustainability report' : 'Your RePlate impact')
@section('subheader', 'Counted from completed handovers only')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-lg-8"><div class="row g-3">
            <div class="col-sm-6"><x-stat label="Meals saved" :value="number_format($stats['meals']).' meals'" icon="egg-fried" /></div>
            <div class="col-sm-6"><x-stat label="CO₂e avoided" :value="number_format($stats['co2'], 1).' kg'" icon="cloud-check" /></div>
            <div class="col-sm-4"><x-stat label="Food rescued" :value="number_format($stats['kg'], 1).' kg'" /></div>
            <div class="col-sm-4"><x-stat label="Recipients served" :value="$stats['recipients_served']" /></div>
            <div class="col-sm-4"><x-stat label="Average rating" :value="$rating !== null ? number_format($rating, 1).' / 5' : '–'" :hint="$rating === null ? 'No ratings yet' : null" /></div>
        </div></div>
        <div class="col-lg-4"><div class="panel-green h-100 d-flex flex-column">
            <h2 class="h5">Share your impact</h2>
            <p class="small" style="color: #dbe7d9">Issue a certificate for any period. It has a code anyone can check, so it can go straight into a CSR report.</p>
            <a href="#certificates" class="btn btn-amber mt-auto">Get a certificate</a>
        </div></div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><strong>Meals saved — last 12 months</strong></div>
                <div class="card-body"><x-bar-chart :labels="$series['labels']" :values="$series['meals']" suffix=" meals" /></div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><strong>By category</strong></div>
                @if (empty($categories))
                    <div class="card-body"><x-empty icon="tags" title="No completed donations yet" /></div>
                @else
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead class="table-light"><tr><th>Category</th><th class="text-end">Meals</th><th class="text-end">kg</th></tr></thead>
                            <tbody>
                            @foreach ($categories as $c)
                                <tr><td>{{ $c['name'] }}</td><td class="text-end">{{ number_format($c['meals']) }}</td><td class="text-end">{{ number_format($c['kg'], 1) }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="card" id="certificates">
        <div class="card-header"><strong><i class="bi bi-award"></i> Impact certificates</strong></div>
        <div class="card-body border-bottom">
            <form method="POST" action="{{ route('donor.certificates.store') }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-sm-4">
                    <label class="form-label small" for="period_start">From</label>
                    <input type="date" id="period_start" name="period_start" value="{{ old('period_start', now()->startOfYear()->toDateString()) }}" max="{{ now()->toDateString() }}" class="form-control @error('period_start') is-invalid @enderror" required>
                    @error('period_start')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-sm-4">
                    <label class="form-label small" for="period_end">To</label>
                    <input type="date" id="period_end" name="period_end" value="{{ old('period_end', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="form-control @error('period_end') is-invalid @enderror" required>
                    @error('period_end')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-sm-4"><button class="btn btn-primary w-100"><i class="bi bi-file-earmark-check"></i> Issue certificate</button></div>
            </form>
        </div>
        @if ($certificates->isEmpty())
            <div class="card-body"><x-empty icon="award" title="No certificates issued yet">Issue one for any period to share your impact.</x-empty></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Code</th><th>Period</th><th class="text-end">Donations</th><th class="text-end">Meals</th><th class="text-end">kg</th><th class="text-end">CO₂e kg</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    @foreach ($certificates as $cert)
                        <tr>
                            <td class="font-monospace">{{ $cert->code }}</td>
                            <td class="small">{{ $cert->period_start->format('M j, Y') }} – {{ $cert->period_end->format('M j, Y') }}</td>
                            <td class="text-end">{{ number_format($cert->donations_count) }}</td>
                            <td class="text-end">{{ number_format($cert->meals_saved) }}</td>
                            <td class="text-end">{{ number_format($cert->weight_kg, 1) }}</td>
                            <td class="text-end">{{ number_format($cert->co2_kg, 1) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('donor.certificates.download', $cert) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i> PDF</a>
                                <a href="{{ route('certificates.verify', $cert->code) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener"><i class="bi bi-patch-check"></i> Verify link</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
