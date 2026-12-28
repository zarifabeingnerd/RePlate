@extends('layouts.app')

@section('title', 'Report #'.$report->id)
@section('header')
    Report #{{ $report->id }} <x-status :status="$report->status" class="fs-6 align-middle" />
@endsection
@section('subheader', $report->reason->label().' · filed '.$report->created_at->format('M j, Y g:i A'))

@section('actions')
    <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Reports</a>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header fw-semibold">Report</div>
                <div class="card-body">
                    <p style="white-space: pre-line">{{ $report->description }}</p>
                    <dl class="row small mb-0">
                        <dt class="col-sm-4">Reporter</dt>
                        <dd class="col-sm-8"><a href="{{ route('admin.users.show', $report->reporter) }}">{{ $report->reporter->displayName() }}</a> <span class="text-muted">({{ $report->reporter->role->label() }})</span></dd>
                        <dt class="col-sm-4">Reported user</dt>
                        <dd class="col-sm-8">
                            @if ($report->reportedUser)
                                <a href="{{ route('admin.users.show', $report->reportedUser) }}">{{ $report->reportedUser->displayName() }}</a>
                                <span class="text-muted">({{ $report->reportedUser->role->label() }})</span>
                                <x-status :status="$report->reportedUser->status" />
                                <div class="text-muted">{{ $priorReports }} other report{{ $priorReports === 1 ? '' : 's' }} against this user</div>
                            @else
                                —
                            @endif
                        </dd>
                        <dt class="col-sm-4">Listing</dt>
                        <dd class="col-sm-8">
                            @if ($report->listing)
                                <a href="{{ route('admin.listings.show', $report->listing) }}">{{ $report->listing->title }}</a> <x-status :status="$report->listing->status" />
                            @else
                                —
                            @endif
                        </dd>
                        <dt class="col-sm-4">Allocation</dt>
                        <dd class="col-sm-8">
                            @if ($report->allocation)
                                <a href="{{ route('allocations.show', $report->allocation) }}">Allocation #{{ $report->allocation->id }}</a> <x-status :status="$report->allocation->status" />
                            @else
                                —
                            @endif
                        </dd>
                        <dt class="col-sm-4">Handled by</dt><dd class="col-sm-8">{{ $report->handler?->name ?? '—' }}</dd>
                        <dt class="col-sm-4">Resolved</dt><dd class="col-sm-8">{{ $report->resolved_at?->format('M j, Y g:i A') ?? '—' }}</dd>
                    </dl>
                </div>
            </div>
            @if ($report->resolution_notes)
                <div class="card">
                    <div class="card-header fw-semibold">Resolution notes</div>
                    <div class="card-body"><p class="mb-0" style="white-space: pre-line">{{ $report->resolution_notes }}</p></div>
                </div>
            @endif
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header fw-semibold">Update report</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.reports.update', $report) }}">
                        @csrf
                        @method('PATCH')
                        <x-select name="status" label="Status" :options="\App\Enums\ReportStatus::options()" :value="$report->status" required />
                        <x-field name="resolution_notes" type="textarea" label="Resolution notes" :value="$report->resolution_notes" rows="5" maxlength="2000"
                                 help="Required when resolving or dismissing. The reporter is notified of every update." />
                        <button class="btn btn-primary">Save update</button>
                    </form>
                    @if ($report->reportedUser && ! $report->reportedUser->isAdmin())
                        <hr>
                        <p class="small text-muted mb-2">To suspend the reported user, or to dispute the listing, use their pages:</p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('admin.users.show', $report->reportedUser) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-person"></i> Reported user</a>
                            @if ($report->listing)<a href="{{ route('admin.listings.show', $report->listing) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-basket"></i> Listing</a>@endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
