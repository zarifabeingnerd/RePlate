@extends('layouts.app')

@section('title', 'Delivery history')
@section('header', 'Delivery history')
@section('subheader', 'Completed and cancelled tasks.')
@section('actions')
    <a href="{{ route('rider.tasks.index') }}" class="btn btn-outline-secondary"><i class="bi bi-bicycle"></i> Tasks</a>
@endsection

@section('content')
    <div class="card">
        @if ($tasks->isEmpty())
            <div class="card-body"><x-empty icon="clock-history" title="No finished tasks yet">Delivered and cancelled tasks will be listed here.</x-empty></div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Food</th>
                            <th>From → To</th>
                            <th>Distance</th>
                            <th>Points</th>
                            <th>Status</th>
                            <th>Dates</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tasks as $task)
                            @php($a = $task->allocation)
                            <tr>
                                <td>
                                    <span class="fw-semibold">{{ $a->listing->title }}</span>
                                    <div class="small text-muted">{{ $a->quantity }} {{ $a->listing->unit->value }}</div>
                                </td>
                                <td class="small">{{ $a->listing->donor->displayName() }} → {{ $a->recipient->displayName() }}</td>
                                <td class="text-nowrap">{{ $task->distance_km !== null ? round($task->distance_km, 1).' km' : '—' }}</td>
                                <td>{{ $task->points_awarded > 0 ? '+'.$task->points_awarded : '—' }}</td>
                                <td><x-status :status="$task->status" /></td>
                                <td class="small text-nowrap">
                                    @if ($task->accepted_at)<div>Accepted {{ $task->accepted_at->format('M j, g:i A') }}</div>@endif
                                    @if ($task->delivered_at)
                                        <div class="text-success">Delivered {{ $task->delivered_at->format('M j, g:i A') }}</div>
                                    @else
                                        <div class="text-muted">Updated {{ $task->updated_at->format('M j, g:i A') }}</div>
                                    @endif
                                </td>
                                <td class="text-end"><a href="{{ route('rider.tasks.show', $task) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $tasks->links() }}</div>
@endsection
