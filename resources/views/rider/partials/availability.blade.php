{{-- Online/offline toggle. Expects $profile (RiderProfile or null). --}}
@php($online = (bool) ($profile?->is_available))
<div class="card mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="fw-semibold">
                <i class="bi bi-circle-fill {{ $online ? 'text-success' : 'text-secondary' }}"></i>
                You are {{ $online ? 'online' : 'offline' }}
            </div>
            <div class="small text-muted">
                @if ($online)
                    You receive alerts for nearby delivery tasks.
                @else
                    Go online to receive alerts for nearby delivery tasks.
                @endif
                @if ($profile?->location_updated_at)
                    Location shared {{ $profile->location_updated_at->diffForHumans() }}.
                @endif
            </div>
        </div>
        <form method="POST" action="{{ route('rider.availability') }}" data-availability>
            @csrf
            <input type="hidden" name="is_available" value="{{ $online ? 0 : 1 }}">
            <input type="hidden" name="latitude" value="">
            <input type="hidden" name="longitude" value="">
            @if ($online)
                <button class="btn btn-outline-secondary"><i class="bi bi-pause-circle"></i> Go offline</button>
            @else
                <button class="btn btn-amber"><i class="bi bi-broadcast"></i> Go online and share location</button>
            @endif
        </form>
    </div>
</div>
