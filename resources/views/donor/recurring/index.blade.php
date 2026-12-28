{{-- Recurring donation schedules. --}}
@extends('layouts.app')

@section('title', 'Recurring donations')
@section('header', 'Recurring donations')
@section('subheader', 'Automatically publish a listing on a schedule')
@section('actions')
    <a href="{{ route('donor.recurring.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle"></i> New schedule</a>
@endsection

@section('content')
    <div class="card">
        @if ($items->isEmpty())
            <div class="card-body"><x-empty icon="arrow-repeat" title="No recurring donations">
                Donate the same surplus regularly? <a href="{{ route('donor.recurring.create') }}">Set up a schedule</a>.
            </x-empty></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Donation</th><th>Schedule</th><th>Next listing</th><th class="text-center">Listings made</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $item->title }}</div>
                                <div class="small text-muted">{{ $item->category->name }} · {{ $item->quantity }} {{ $item->unit->value }} · {{ $item->storage_condition->label() }}</div>
                            </td>
                            <td class="small">{{ $item->scheduleLabel() }}<div class="text-muted">Safe for {{ $item->shelf_life_hours }} h</div></td>
                            <td class="small">{{ $item->is_active && $item->next_run_at ? $item->next_run_at->format('D, M j g:i A') : '—' }}</td>
                            <td class="text-center">{{ $item->listings_count }}</td>
                            <td>@if ($item->is_active)<span class="badge pill-ok">Active</span>@else<span class="badge pill-off">Paused</span>@endif</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <form method="POST" action="{{ route('donor.recurring.toggle', $item) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary" title="{{ $item->is_active ? 'Pause' : 'Resume' }}">
                                            <i class="bi bi-{{ $item->is_active ? 'pause' : 'play' }}-fill"></i> {{ $item->is_active ? 'Pause' : 'Resume' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('donor.recurring.edit', $item) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Edit</a>
                                    <form method="POST" action="{{ route('donor.recurring.destroy', $item) }}" data-confirm="Delete this recurring donation? Listings already created are kept.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" aria-label="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
