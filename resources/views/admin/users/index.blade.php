@extends('layouts.app')

@section('title', 'Users')
@section('header', 'User directory')
@section('subheader', 'Approve, suspend and manage every account on the platform')

@section('content')
    <form method="GET" action="{{ route('admin.users.index') }}" class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small mb-1" for="q">Search</label>
                <input id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, email, phone or organization">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1" for="role">Role</label>
                <select id="role" name="role" class="form-select">
                    <option value="">All roles</option>
                    @foreach (\App\Enums\UserRole::options() as $v => $l)
                        <option value="{{ $v }}" @selected(request('role') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1" for="status">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach (\App\Enums\UserStatus::options() as $v => $l)
                        <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1"><i class="bi bi-search"></i> Filter</button>
                @if (request()->hasAny(['q', 'role', 'status']))
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </div>
    </form>

    @forelse ($users as $u)
        <div class="card row-card">
            <div class="what">
                <div class="fw-semibold">{{ $u->displayName() }}</div>
                <div class="small text-muted text-break">{{ $u->organization ? $u->name.' · ' : '' }}{{ $u->email }}</div>
            </div>
            <div class="small text-muted when">Joined {{ $u->created_at->format('M j, Y') }}</div>
            <span class="badge pill-off">{{ $u->role->label() }}</span>
            <x-status :status="$u->status" />
            <a href="{{ route('admin.users.show', $u) }}" class="btn btn-sm btn-outline-secondary" aria-label="View {{ $u->displayName() }}">View profile</a>
        </div>
    @empty
        <div class="card card-body"><x-empty icon="people" title="No users match these filters" /></div>
    @endforelse
    <div class="mt-3">{{ $users->links() }}</div>
@endsection
