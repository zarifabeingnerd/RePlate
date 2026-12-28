@extends('layouts.app')
@section('title', 'My reports')
@section('header', 'My reports')
@section('actions')<a class="btn btn-outline-danger btn-sm" href="{{ route('reports.create') }}"><i class="bi bi-flag"></i> New report</a>@endsection
@section('content')
<div class="card"><div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead><tr><th>#</th><th>Reason</th><th>About</th><th>Status</th><th>Outcome</th><th>Submitted</th></tr></thead>
        <tbody>
        @forelse ($reports as $r)
            <tr>
                <td>{{ $r->id }}</td>
                <td>{{ $r->reason->label() }}</td>
                <td class="small">{{ $r->reportedUser?->displayName() }} {{ $r->listing?->title }}</td>
                <td><x-status :status="$r->status" /></td>
                <td class="small">{{ $r->resolution_notes }}</td>
                <td class="small">{{ $r->created_at->format('M j, Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="flag" title="You haven't submitted any reports" /></td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $reports->links() }}</div>
@endsection
