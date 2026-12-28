{{-- Bulk donation: several items sharing one pickup. --}}
@extends('layouts.app')

@php
    $categoryOptions = $categories->mapWithKeys(fn ($c) => [$c->id => $c->name.($c->max_shelf_hours ? ' (safe ≤ '.$c->max_shelf_hours.' h)' : '')])->all();
    $rows = array_keys(old('items', [0 => [], 1 => []]));
@endphp

@section('title', 'Bulk donation')
@section('header', 'Bulk donation')
@section('subheader', 'List several food items with one shared pickup')

@section('content')
    <form method="POST" action="{{ route('donor.listings.bulk.store') }}">
        @csrf
        <div class="row g-4">
            <div class="col-lg-7">
                <div data-repeater="#bulk-item-template">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h5 mb-0">Items</h2>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add><i class="bi bi-plus-lg"></i> Add item</button>
                    </div>
                    @error('items')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                    <div data-repeater-list>
                        @foreach ($rows as $index)
                            @include('donor.listings._bulk-item', ['index' => $index])
                        @endforeach
                        {{-- app.js numbers new rows from the child count; pad so re-rendered rows with gaps in their keys are not reused. --}}
                        @for ($i = count($rows); $i <= max($rows); $i++)<div hidden></div>@endfor
                    </div>
                    <div class="form-text">Between 2 and 20 items.</div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card mb-4">
                    <div class="card-header"><strong><i class="bi bi-shield-check"></i> Shared food safety</strong></div>
                    <div class="card-body">
                        <x-field name="prepared_at" label="Prepared at" type="datetime-local" help="Leave blank if just prepared." />
                        <x-field name="expires_at" label="Safe to eat until" type="datetime-local" required help="Applies to all items; must fit each category's shelf life." />
                    </div>
                </div>
                <div class="card mb-4">
                    <div class="card-header"><strong>Shared pickup</strong></div>
                    <div class="card-body">
                        <x-location-picker addressName="pickup_address" addressLabel="Pickup address"
                                           :address="$user->organization?->address ?? $user->address" :lat="$user->latitude" :lng="$user->longitude" />
                        <x-field name="pickup_instructions" label="Pickup instructions" type="textarea" maxlength="1000" />
                        <div class="form-check">
                            <input type="hidden" name="needs_delivery" value="0">
                            <input class="form-check-input" type="checkbox" name="needs_delivery" value="1" id="needs_delivery" @checked(old('needs_delivery'))>
                            <label class="form-check-label" for="needs_delivery">Request a volunteer rider for delivery</label>
                        </div>
                    </div>
                </div>
                <button class="btn btn-primary w-100"><i class="bi bi-megaphone"></i> Publish all items</button>
            </div>
        </div>
    </form>

    <template id="bulk-item-template">
        @include('donor.listings._bulk-item', ['index' => '__INDEX__'])
    </template>
@endsection
