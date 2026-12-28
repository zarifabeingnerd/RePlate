@extends('layouts.app')

@section('title', 'Food categories')
@section('header', 'Food categories')
@section('subheader', 'Conversion factors used for meals, weight and CO₂e impact calculations')

@section('actions')
    <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#createCategory" aria-expanded="{{ $errors->any() && old('_create') ? 'true' : 'false' }}" aria-controls="createCategory"><i class="bi bi-plus-lg"></i> New category</button>
@endsection

@section('content')
    <div class="collapse {{ old('_create') ? 'show' : '' }} mb-3" id="createCategory">
        <div class="card card-body">
            <h2 class="h6">New category</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}">
                @csrf
                <input type="hidden" name="_create" value="1">
                <div class="row g-2">
                    <div class="col-md-3"><x-field name="name" label="Name" required maxlength="60" /></div>
                    <div class="col-md-2"><x-field name="icon" label="Icon" placeholder="e.g. egg-fried" maxlength="40" pattern="[a-z0-9-]+" help="Bootstrap Icons name" /></div>
                    <div class="col-md-2"><x-field name="kg_per_serving" type="number" label="Kg per serving" step="0.001" min="0.05" max="10" required /></div>
                    <div class="col-md-2"><x-field name="co2_per_kg" type="number" label="CO₂e kg per kg" step="0.001" min="0" max="50" required /></div>
                    <div class="col-md-2"><x-field name="max_shelf_hours" type="number" label="Max shelf hours" min="1" max="8760" help="Optional" /></div>
                    <div class="col-md-1 d-flex align-items-center">
                        <div class="form-check mt-md-3">
                            <input type="checkbox" class="form-check-input" id="new-active" name="is_active" value="1" @checked(old('_create') ? old('is_active') : true)>
                            <label class="form-check-label" for="new-active">Active</label>
                        </div>
                    </div>
                </div>
                <button class="btn btn-primary">Create category</button>
            </form>
        </div>
    </div>

    <div class="card">
        @if ($categories->isEmpty())
            <div class="card-body"><x-empty icon="tags" title="No categories yet" /></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Category</th><th class="text-end">Kg / serving</th><th class="text-end">CO₂e / kg</th><th class="text-end">Max shelf</th><th class="text-end">Listings</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $c)
                            <tr>
                                <td><i class="bi bi-{{ $c->icon ?: 'basket' }} text-primary me-1"></i> <span class="fw-semibold">{{ $c->name }}</span>
                                    <div class="small text-muted">{{ $c->slug }}</div></td>
                                <td class="text-end">{{ rtrim(rtrim(number_format($c->kg_per_serving, 3), '0'), '.') }}</td>
                                <td class="text-end">{{ rtrim(rtrim(number_format($c->co2_per_kg, 3), '0'), '.') }}</td>
                                <td class="text-end">{{ $c->max_shelf_hours ? $c->max_shelf_hours.' h' : '—' }}</td>
                                <td class="text-end">{{ $c->listings_count }}</td>
                                <td>@if ($c->is_active)<span class="badge pill-ok">Active</span>@else<span class="badge pill-off">Inactive</span>@endif</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#edit-{{ $c->id }}" aria-expanded="false" aria-controls="edit-{{ $c->id }}">Edit</button>
                                        <form method="POST" action="{{ route('admin.categories.destroy', $c) }}"
                                              data-confirm="{{ $c->listings_count ? 'This category has listings, so it will be deactivated instead of deleted. Continue?' : 'Delete this category?' }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">{{ $c->listings_count ? 'Deactivate' : 'Delete' }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <tr class="collapse" id="edit-{{ $c->id }}">
                                <td colspan="7" class="bg-light">
                                    <form method="POST" action="{{ route('admin.categories.update', $c) }}" class="row g-2 align-items-end">
                                        @csrf
                                        @method('PATCH')
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1" for="name-{{ $c->id }}">Name</label>
                                            <input id="name-{{ $c->id }}" name="name" value="{{ $c->name }}" class="form-control form-control-sm" required maxlength="60">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1" for="icon-{{ $c->id }}">Icon</label>
                                            <input id="icon-{{ $c->id }}" name="icon" value="{{ $c->icon }}" class="form-control form-control-sm" maxlength="40" pattern="[a-z0-9-]+">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1" for="kps-{{ $c->id }}">Kg / serving</label>
                                            <input id="kps-{{ $c->id }}" type="number" name="kg_per_serving" value="{{ $c->kg_per_serving }}" step="0.001" min="0.05" max="10" class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1" for="co2-{{ $c->id }}">CO₂e / kg</label>
                                            <input id="co2-{{ $c->id }}" type="number" name="co2_per_kg" value="{{ $c->co2_per_kg }}" step="0.001" min="0" max="50" class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-md-1">
                                            <label class="form-label small mb-1" for="shelf-{{ $c->id }}">Shelf h</label>
                                            <input id="shelf-{{ $c->id }}" type="number" name="max_shelf_hours" value="{{ $c->max_shelf_hours }}" min="1" max="8760" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-md-1">
                                            <div class="form-check mb-1">
                                                <input type="checkbox" class="form-check-input" id="active-{{ $c->id }}" name="is_active" value="1" @checked($c->is_active)>
                                                <label class="form-check-label small" for="active-{{ $c->id }}">Active</label>
                                            </div>
                                        </div>
                                        <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">Save</button></div>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
