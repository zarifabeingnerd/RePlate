@extends('layouts.guest')
@section('title', 'Join RePlate')
@php
    $picked = old('role', request('role'));
    $picked = in_array($picked, ['donor', 'recipient', 'rider'], true) ? $picked : null;
    $shop = request('type') === 'grocery';
    $donorTypes = ['restaurant' => 'Restaurant', 'grocery' => 'Grocery store / supershop', 'caterer' => 'Caterer', 'household' => 'Household'];
    $recipientTypes = ['individual' => 'Individual / family', 'ngo' => 'NGO', 'shelter' => 'Shelter'];
    $entry = [
        ['donor', null, 'shop', 'Food donor', 'Restaurants, caterers and households with surplus food.'],
        ['recipient', null, 'people', 'Recipient organization', 'NGOs, shelters and families who can use it.'],
        ['donor', 'grocery', 'cart3', 'Supershop', 'Grocery stores with regular surplus stock.'],
        ['rider', null, 'bicycle', 'Volunteer rider', 'People who can pick up and deliver nearby.'],
    ];
    $title = $shop ? 'supershop' : ['donor' => 'donor', 'recipient' => 'recipient', 'rider' => 'volunteer'][$picked ?? 'donor'];
@endphp
@section('width', $picked ? '720px' : '820px')
@section('content')
@if (! $picked)
    <div class="text-center mb-4"><h1 class="text-primary">Join the RePlate network</h1><p class="text-muted">Pick the role that fits you. Every account is verified before it can donate, claim or deliver.</p></div>
    <div class="panel-sand p-4">
        <div class="row g-3">
            @foreach ($entry as [$role, $type, $icon, $label, $desc])
                <div class="col-sm-6"><a class="option text-decoration-none text-reset" href="{{ route('register', array_filter(['role' => $role, 'type' => $type])) }}"><span class="box">
                    <span class="icon-dot soft mb-2"><i class="bi bi-{{ $icon }}"></i></span>
                    <span class="d-block fw-semibold">{{ $label }}</span><span class="small text-muted">{{ $desc }}</span></span></a></div>
            @endforeach
        </div>
        <p class="small mt-4 mb-0">Already registered? <a href="{{ route('login') }}">Log in</a></p>
    </div>
@else
<div class="panel-sand p-4 p-md-5">
    <div class="eyebrow accent">Step 1 of 2</div>
    <h1 class="h2 text-primary">Create {{ $title === 'supershop' ? 'supershop' : $title }} account</h1>
    <p class="text-muted">Next you upload a document so our team can verify you. <a href="{{ route('register') }}">Change role</a></p>

    <form method="POST" action="{{ route('register', array_filter(['role' => $picked, 'type' => request('type')])) }}">@csrf
        <input type="hidden" name="role" value="{{ $picked }}">
        @error('role')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

        <div class="row">
            <div class="col-md-6"><x-field name="name" label="Your full name" required autofocus /></div>
            <div class="col-md-6"><x-field name="phone" label="Mobile number" placeholder="+8801XXXXXXXXX" required help="Used for pickup coordination and optional SMS alerts." /></div>
            <div class="col-md-6"><x-field name="email" label="Email" type="email" required autocomplete="username" /></div>
            <div class="col-md-3"><x-field name="password" label="Password" type="password" required autocomplete="new-password" /></div>
            <div class="col-md-3"><x-field name="password_confirmation" label="Confirm" type="password" required /></div>
        </div>

        @if ($picked !== 'rider')
        <fieldset class="mb-2">
            <legend class="h5 mt-2">Organization</legend>
            <div class="row">
                <div class="col-md-6"><x-select name="org_type" :label="$picked === 'donor' ? 'Donor type' : 'Recipient type'" :options="$picked === 'donor' ? $donorTypes : $recipientTypes" :value="$shop ? 'grocery' : null" placeholder="Choose…" required /></div>
                <div class="col-md-6"><x-field name="organization_name" label="Organization name" help="Required for businesses, NGOs and shelters." /></div>
                <div class="col-md-6"><x-field name="registration_number" label="Registration / trade licence no. (optional)" /></div>
                @if ($picked === 'recipient')
                <div class="col-md-3"><x-field name="daily_capacity" label="Meals / day" type="number" min="1" :value="old('daily_capacity', 20)" /></div>
                <div class="col-md-3"><x-field name="people_served" label="People served" type="number" min="1" :value="old('people_served', 1)" /></div>
                @endif
            </div>
            @if ($picked === 'recipient')
            <div class="form-check">
                <input type="hidden" name="can_self_pickup" value="0">
                <input class="form-check-input" type="checkbox" name="can_self_pickup" value="1" id="csp" @checked(old('can_self_pickup', true))>
                <label class="form-check-label" for="csp">We can collect food ourselves</label>
            </div>
            @endif
        </fieldset>
        @else

        <fieldset class="mb-2">
            <legend class="h5 mt-2">Rider details</legend>
            <div class="row">
                <div class="col-md-6"><x-select name="vehicle_type" label="Vehicle" :options="\App\Models\RiderProfile::VEHICLES" :value="old('vehicle_type', 'bicycle')" /></div>
                <div class="col-md-6"><x-field name="service_radius_km" label="Service radius (km)" type="number" min="1" max="50" :value="old('service_radius_km', 10)" /></div>
            </div>
        </fieldset>
        @endif

        <x-location-picker addressLabel="Address (pickup / delivery location)" />

        <button class="btn btn-primary btn-lg w-100">Create account</button>
        <p class="text-center small mt-3 mb-0">Already registered? <a href="{{ route('login') }}">Log in</a></p>
    </form>
</div>
@endif
@endsection
