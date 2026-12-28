{{-- Create / edit a recurring donation. --}}
@extends('layouts.app')

@php
    $editing = $item->exists;
    $categoryOptions = $categories->mapWithKeys(fn ($c) => [$c->id => $c->name.($c->max_shelf_hours ? ' (safe ≤ '.$c->max_shelf_hours.' h)' : '')])->all();
    $days = array_map('intval', (array) old('days_of_week', $item->days_of_week ?? []));
    $dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
@endphp

@section('title', $editing ? 'Edit recurring donation' : 'New recurring donation')
@section('header', $editing ? 'Edit recurring donation' : 'New recurring donation')
@section('subheader', 'A listing is published automatically at the chosen time')

@section('content')
    <form method="POST" action="{{ $editing ? route('donor.recurring.update', $item) : route('donor.recurring.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card mb-4">
                    <div class="card-header"><strong>Food</strong></div>
                    <div class="card-body">
                        <x-select name="food_category_id" label="Category" :options="$categoryOptions" :value="$item->food_category_id" placeholder="Choose a category" required />
                        <x-field name="title" label="Title" :value="$item->title" maxlength="120" required />
                        <x-field name="description" label="Description" type="textarea" :value="$item->description" maxlength="2000" />
                        <div class="row">
                            <div class="col-sm-6"><x-field name="quantity" label="Quantity" type="number" min="1" max="10000" :value="$item->quantity" required /></div>
                            <div class="col-sm-6"><x-select name="unit" label="Unit" :options="\App\Enums\QuantityUnit::options()" :value="$item->unit" required /></div>
                        </div>
                        <div class="row">
                            <div class="col-sm-6"><x-select name="storage_condition" label="Storage condition" :options="\App\Enums\StorageCondition::options()" :value="$item->storage_condition" required /></div>
                            <div class="col-sm-6"><x-field name="shelf_life_hours" label="Safe for (hours after publishing)" type="number" min="1" max="72" :value="$item->shelf_life_hours" required /></div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><strong>Schedule</strong></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-sm-6"><x-select name="frequency" label="Frequency" :options="\App\Enums\RecurrenceFrequency::options()" :value="$item->frequency" required /></div>
                            <div class="col-sm-6"><x-field name="publish_time" label="Publish time" type="time" :value="substr((string) $item->publish_time, 0, 5)" required /></div>
                        </div>
                        <div class="mb-1"><span class="form-label">Days of week</span> <span class="small text-muted">(weekly only)</span></div>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach ($dayNames as $i => $name)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="days_of_week[]" value="{{ $i }}" id="dow-{{ $i }}" @checked(in_array($i, $days, true))>
                                    <label class="form-check-label" for="dow-{{ $i }}">{{ $name }}</label>
                                </div>
                            @endforeach
                        </div>
                        @error('days_of_week')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        @error('days_of_week.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        <div class="form-check form-switch mt-3">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $item->is_active))>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card mb-4">
                    <div class="card-header"><strong>Pickup</strong></div>
                    <div class="card-body">
                        <x-location-picker addressName="pickup_address" addressLabel="Pickup address"
                                           :address="$item->pickup_address" :lat="$item->latitude" :lng="$item->longitude" />
                        <div class="form-check">
                            <input type="hidden" name="needs_delivery" value="0">
                            <input class="form-check-input" type="checkbox" name="needs_delivery" value="1" id="needs_delivery" @checked(old('needs_delivery', $item->needs_delivery))>
                            <label class="form-check-label" for="needs_delivery">Request a volunteer rider for delivery</label>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-save"></i> {{ $editing ? 'Save changes' : 'Create schedule' }}</button>
                    <a href="{{ route('donor.recurring.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </div>
        </div>
    </form>
@endsection
