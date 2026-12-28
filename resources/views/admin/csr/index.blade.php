{{-- CSR reports are the donor impact certificates (CertificateService); no separate report type exists. --}}
@extends('layouts.app')
@section('title', 'CSR reports')
@section('header', 'CSR report management')
@section('subheader', 'Impact reports for donors, counted from completed handovers only')
@section('headtools')
    <a class="btn btn-outline-secondary" href="{{ route('admin.exports', 'donations') }}"><i class="bi bi-download"></i> Export CSV</a>
    <a class="btn btn-primary" href="{{ route('admin.analytics') }}"><i class="bi bi-bar-chart"></i> Analytics</a>
@endsection

@section('content')
    <div class="row g-4 mb-4">
        <div class="col-xl-7"><div class="card h-100"><div class="card-body">
            <h2 class="h6 mb-3">New report</h2>
            @if ($donor)
                <form method="GET" action="{{ route('admin.csr.index') }}" class="row g-2 align-items-end mb-4">
                    <div class="col-sm-12"><label class="form-label" for="donor">Donor</label>
                        <select id="donor" name="donor" class="form-select">@foreach ($donors as $d)<option value="{{ $d->id }}" @selected($d->is($donor))>{{ $d->displayName() }}</option>@endforeach</select></div>
                    <div class="col-6 col-sm-4"><label class="form-label" for="from">From</label><input type="date" id="from" name="from" class="form-control" value="{{ $from->toDateString() }}" max="{{ now()->toDateString() }}" required></div>
                    <div class="col-6 col-sm-4"><label class="form-label" for="to">To</label><input type="date" id="to" name="to" class="form-control" value="{{ $to->toDateString() }}" max="{{ now()->toDateString() }}" required></div>
                    <div class="col-sm-4"><button class="btn btn-outline-primary w-100">Show figures</button></div>
                </form>
                <div class="eyebrow mb-2">{{ $donor->displayName() }}, {{ $from->format('M j, Y') }} – {{ $to->format('M j, Y') }}</div>
                <div class="tiles mb-3">
                    <div><span>Meals saved</span><strong>{{ number_format($totals['meals']) }}</strong></div>
                    <div><span>Food rescued</span><strong>{{ number_format($totals['kg'], 1) }} kg</strong></div>
                    <div><span>CO₂e avoided</span><strong>{{ number_format($totals['co2'], 1) }} kg</strong></div>
                </div>
                <form method="POST" action="{{ route('admin.csr.store') }}">@csrf
                    <input type="hidden" name="donor" value="{{ $donor->id }}"><input type="hidden" name="from" value="{{ $from->toDateString() }}"><input type="hidden" name="to" value="{{ $to->toDateString() }}">
                    <button class="btn btn-primary" @disabled($totals['donations'] === 0)><i class="bi bi-file-earmark-plus"></i> Generate report</button>
                    <span class="small text-muted ms-1">{{ $totals['donations'] === 0 ? 'No completed donations in this period.' : 'The donor will also see it on their impact page.' }}</span>
                </form>
            @else
                <x-empty icon="shop" title="No donors yet" />
            @endif
        </div></div></div>
        <div class="col-xl-5"><div class="card h-100"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3"><h2 class="h6 mb-0">Latest report</h2>
                @if ($latest)<a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.csr.download', $latest) }}"><i class="bi bi-download"></i> PDF</a>@endif</div>
            @if ($latest)
                <div class="report-preview">
                    <div class="d-flex justify-content-between small fw-semibold text-primary mb-2"><span>RePlate</span><span class="font-monospace">{{ $latest->code }}</span></div>
                    <div class="h5 mb-1">{{ $latest->user->displayName() }}</div>
                    <div class="small text-muted mb-3">{{ $latest->period_start->format('M j, Y') }} – {{ $latest->period_end->format('M j, Y') }}</div>
                    <p class="small mb-0">{{ number_format($latest->donations_count) }} completed {{ \Illuminate\Support\Str::plural('donation', $latest->donations_count) }} provided {{ number_format($latest->meals_saved) }} meals, rescued {{ number_format($latest->weight_kg, 1) }} kg of food and avoided {{ number_format($latest->co2_kg, 1) }} kg of CO₂e.</p>
                </div>
            @else
                <x-empty icon="file-earmark-bar-graph" title="No reports yet">Generate one to see it here.</x-empty>
            @endif
        </div></div></div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="h6 mb-0">Generated reports</h2></div>
        @if ($reports->isEmpty())
            <div class="card-body"><x-empty icon="files" title="No reports generated" /></div>
        @else
            <div class="table-responsive"><table class="table align-middle">
                <thead><tr><th>Donor</th><th>Period</th><th>Generated</th><th class="text-end">Meals</th><th class="text-end">Actions</th></tr></thead>
                <tbody>@foreach ($reports as $r)<tr>
                    <td><a class="fw-semibold" href="{{ route('admin.users.show', $r->user) }}">{{ $r->user->displayName() }}</a><div class="small text-muted font-monospace">{{ $r->code }}</div></td>
                    <td class="small">{{ $r->period_start->format('M j, Y') }} – {{ $r->period_end->format('M j, Y') }}</td>
                    <td class="small">{{ $r->created_at->format('M j, Y') }}</td>
                    <td class="text-end">{{ number_format($r->meals_saved) }}</td>
                    <td class="text-end text-nowrap"><a href="{{ route('admin.csr.download', $r) }}">Download</a> · <a href="{{ route('certificates.verify', $r->code) }}" target="_blank" rel="noopener">Verify</a></td>
                </tr>@endforeach</tbody></table></div>
        @endif
    </div>
    <div class="mt-3">{{ $reports->links() }}</div>
@endsection
