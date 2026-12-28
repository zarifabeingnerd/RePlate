@extends('layouts.app')
@section('title', 'Profile')
@section('header', 'Profile & settings')
@section('subheader', 'Your details, preferences and security')
@section('content')
<div class="card mb-4"><div class="card-body p-4 d-flex flex-wrap align-items-center gap-3">
    <x-avatar :user="$user" large />
    <div class="flex-grow-1">
        <div class="d-flex flex-wrap align-items-center gap-2"><h2 class="h5 mb-0">{{ $user->displayName() }}</h2>@if ($user->isActive() && ! $user->isAdmin())<span class="badge pill-ok"><i class="bi bi-patch-check-fill"></i> Verified</span>@else<x-status :status="$user->status" />@endif</div>
        <div class="text-muted small">{{ $user->organization?->type->label() ?? $user->role->label() }} · member since {{ $user->created_at->format('M Y') }}@if ($rating) · <i class="bi bi-star-fill text-amber"></i> {{ $rating }} / 5 @endif</div>
        @if ($user->address)<div class="small"><i class="bi bi-geo-alt"></i> {{ $user->address }}</div>@endif
    </div>
    <a class="btn btn-amber" href="#account">Edit profile</a>
</div></div>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4" id="account"><div class="card-body p-4">
            <h2 class="h5 mb-3">Account</h2>
            <form method="POST" action="{{ route('profile.update') }}">@csrf @method('PATCH')
                <div class="row">
                    <div class="col-md-6"><x-field name="name" label="Name" :value="$user->name" required /></div>
                    <div class="col-md-6"><x-field name="phone" label="Mobile" :value="$user->phone" /></div>
                    <div class="col-12"><x-field name="email" label="Email" type="email" :value="$user->email" required /></div>
                </div>
                <x-location-picker :lat="$user->latitude" :lng="$user->longitude" :address="$user->address" addressLabel="Default address (used for nearby matching)" />
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="notify_sms" value="1" id="sms" @checked(old('notify_sms', $user->notify_sms))>
                    <label class="form-check-label" for="sms">Also send important alerts by SMS (for low connectivity)</label>
                </div>
                <button class="btn btn-primary">Save account</button>
            </form>
        </div></div>

        @if ($user->organization || $user->isRecipient() || $user->isRider())
        <div class="card mb-4"><div class="card-body">
            <h2 class="h5 mb-3">{{ $user->isRider() ? 'Rider settings' : 'Organization & capacity' }}</h2>
            <form method="POST" action="{{ route('profile.settings') }}">@csrf @method('PATCH')
                @if ($org = $user->organization)
                    <x-field name="organization_name" label="Organization name" :value="$org->name" required />
                    <x-field name="registration_number" label="Registration number" :value="$org->registration_number" />
                    <x-field name="description" label="About" type="textarea" :value="$org->description" />
                @endif
                @if ($user->isRecipient())
                    @php($rp = $user->recipientProfile)
                    <div class="row">
                        <div class="col-md-6"><x-field name="daily_capacity" label="Daily capacity (meals)" type="number" min="1" :value="$rp->daily_capacity" help="We never allocate more than this per day." /></div>
                        <div class="col-md-6"><x-field name="people_served" label="People served" type="number" min="1" :value="$rp->people_served" /></div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="can_self_pickup" value="1" id="csp" @checked($rp->can_self_pickup)>
                        <label class="form-check-label" for="csp">We can collect food ourselves</label>
                    </div>
                    <label class="form-label">Preferred food categories (boosts matching)</label>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach ($categories as $c)
                            <input type="checkbox" class="btn-check" name="preferred_category_ids[]" value="{{ $c->id }}" id="pc{{ $c->id }}" @checked(in_array($c->id, $rp->preferred_category_ids ?? []))>
                            <label class="btn btn-sm btn-outline-primary" for="pc{{ $c->id }}">{{ $c->name }}</label>
                        @endforeach
                    </div>
                    <div class="small text-muted mb-3">Priority level (set by administrators): {{ $rp->priority_level }}/5</div>
                @endif
                @if ($user->isRider())
                    <div class="row">
                        <div class="col-md-6"><x-select name="vehicle_type" label="Vehicle" :options="\App\Models\RiderProfile::VEHICLES" :value="$user->riderProfile->vehicle_type" /></div>
                        <div class="col-md-6"><x-field name="service_radius_km" label="Service radius (km)" type="number" min="1" max="50" :value="$user->riderProfile->service_radius_km" /></div>
                    </div>
                @endif
                <button class="btn btn-primary">Save settings</button>
            </form>
        </div></div>
        @endif

        <div class="card mb-4"><div class="card-body">
            <h2 class="h5 mb-3">Change password</h2>
            <form method="POST" action="{{ route('password.update') }}">@csrf @method('PUT')
                <div class="row">
                    <div class="col-md-4"><x-field name="current_password" label="Current" type="password" autocomplete="current-password" /></div>
                    <div class="col-md-4"><x-field name="password" label="New" type="password" autocomplete="new-password" /></div>
                    <div class="col-md-4"><x-field name="password_confirmation" label="Confirm" type="password" /></div>
                </div>
                @foreach ($errors->updatePassword->all() as $e)<div class="text-danger small">{{ $e }}</div>@endforeach
                <button class="btn btn-outline-primary">Update password</button>
            </form>
        </div></div>

        @unless ($user->isAdmin())
        <div class="card border-danger"><div class="card-body">
            <h2 class="h6 text-danger">Delete account</h2>
            <form method="POST" action="{{ route('profile.destroy') }}" class="row g-2 align-items-end" data-confirm="Permanently delete your account and all its data?">@csrf @method('DELETE')
                <div class="col-sm-8"><label class="form-label small" for="delpw">Confirm with your password</label><input id="delpw" type="password" name="password" class="form-control" required></div>
                <div class="col-sm-4"><button class="btn btn-outline-danger w-100">Delete</button></div>
                @foreach ($errors->userDeletion->all() as $e)<div class="text-danger small">{{ $e }}</div>@endforeach
            </form>
        </div></div>
        @endunless
    </div>

    <div class="col-lg-5">
        <div class="panel-blush mb-4">
            <h2 class="h6">Log out</h2>
            <p class="small text-muted">You will need your email and password to come back.</p>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-red w-100">Log out</button></form>
        </div>
        @if ($badges)
        <div class="card"><div class="card-body">
            <h2 class="h6">Badges</h2>
            @foreach ($badges as $b)
                <div class="mb-3">
                    <div class="d-flex justify-content-between"><span><i class="bi bi-{{ $b['badge']->icon }} {{ $b['earned_at'] ? 'text-warning' : 'text-muted' }}"></i> {{ $b['badge']->name }}</span><span class="small text-muted">{{ $b['earned_at'] ? 'Earned' : $b['percent'].'%' }}</span></div>
                    <div class="small text-muted">{{ $b['badge']->description }}</div>
                    <div class="progress" style="height:6px"><div class="progress-bar bg-primary" style="width: {{ $b['percent'] }}%"></div></div>
                </div>
            @endforeach
        </div></div>
        @endif
    </div>
</div>
@endsection
