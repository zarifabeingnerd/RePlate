@extends('layouts.app')

@php($tabs = ['active' => 'Active', 'open' => 'Open', 'investigating' => 'Investigating', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed', 'all' => 'All'])

@section('title', 'Fraud & disputes')
@section('header', 'Fraud & disputes')
@section('subheader', 'Reports filed by users about listings, pickups and other users')

@section('content')
    <ul class="nav nav-pills flex-wrap mb-3">
        @foreach ($tabs as $key => $label)
            <li class="nav-item"><a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.reports.index', ['status' => $key]) }}">{{ $label }}</a></li>
        @endforeach
    </ul>

    <div class="card">
        @if ($reports->isEmpty())
            <div class="card-body"><x-empty icon="flag" title="No reports in this view" /></div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Reason</th><th>Reporter</th><th>Reported user</th><th>Listing</th><th>Status</th><th>Filed</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $r)
                            <tr>
                                <td>{{ $r->id }}</td>
                                <td>{{ $r->reason->label() }}</td>
                                <td class="small">{{ $r->reporter->displayName() }}</td>
                                <td class="small">{{ $r->reportedUser?->displayName() ?? '—' }}</td>
                                <td class="small">{{ $r->listing ? \Illuminate\Support\Str::limit($r->listing->title, 40) : '—' }}</td>
                                <td><x-status :status="$r->status" /></td>
                                <td class="small text-nowrap">{{ $r->created_at->format('M j, Y') }}</td>
                                <td class="text-end"><a href="{{ route('admin.reports.show', $r) }}" class="btn btn-sm btn-outline-primary">Review</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $reports->links() }}</div>
@endsection
