@extends('layouts.guest')
@section('title', 'Rescue surplus food before it goes to waste')
@section('body', 'landing')
@section('wide')
<main>
    <section class="landing-hero d-flex">
        <div class="container">
            <h1>Rescue surplus food before it goes to waste</h1>
            <p class="lead text-white my-4" style="max-width: 32rem">RePlate connects kitchens and shops that have good food left over with nearby shelters, NGOs and families who can use it today.</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('register', ['role' => 'donor']) }}" class="btn btn-coral btn-lg">Donate food</a>
                <a href="{{ route('register', ['role' => 'recipient']) }}" class="btn btn-light btn-lg">Find food</a>
            </div>
        </div>
    </section>

    <section class="section" id="how"><div class="container">
        <div class="section-head">
            <div class="eyebrow accent mb-2">How it works</div>
            <h2 style="color: var(--rp-brown)">From surplus to served in three simple steps</h2>
            <p class="text-muted mb-0">Every step is timed, tracked and confirmed, so food moves while it is still safe to eat.</p>
        </div>
        <div class="row g-4">
            @foreach ([
                ['basket', 'List surplus food', 'A donor posts what is left, how it was stored and when it must be eaten by.', ['One form, a few minutes', 'Food-safety time limits', 'Bulk and repeat donations']],
                ['diagram-3', 'Match with a recipient', 'Nearby verified recipients can request it. Need, distance and fairness decide who gets it.', ['Closest partners first', 'Fair-share allocation', 'Daily capacity respected']],
                ['bicycle', 'Pick up or deliver', 'The recipient collects it, or a volunteer rides it over. A one-time code confirms the handover.', ['QR or 6-digit code', 'Live delivery status', 'Impact counted on completion']],
            ] as $i => [$icon, $title, $text, $points])
                <div class="col-md-4"><div class="step-card">
                    <div class="d-flex align-items-center gap-2 mb-3"><span class="icon-dot"><i class="bi bi-{{ $icon }}"></i></span><span class="eyebrow">Step {{ $i + 1 }}</span></div>
                    <h3 class="h5" style="color: var(--rp-brown)">{{ $title }}</h3>
                    <p class="text-muted">{{ $text }}</p>
                    <ul class="p-0 m-0 small">@foreach ($points as $p)<li><i class="bi bi-check-circle-fill"></i>{{ $p }}</li>@endforeach</ul>
                </div></div>
            @endforeach
        </div>
    </div></section>

    <section class="section pt-0" id="who"><div class="container">
        <div class="section-head">
            <div class="eyebrow text-coral mb-2">Who it's for</div>
            <h2 class="text-primary">Built for kitchens, shelters, and volunteers</h2>
            <p class="text-muted mb-0">Each role gets its own workspace on the web and in the mobile app.</p>
        </div>
        <div class="row g-4">
            @foreach ([
                ['kitchen', 'Restaurants and shops', 'List leftovers at closing time, set up repeat donations and download certificates for your CSR reporting.', 'donor', 'Start donating'],
                ['shelter', 'Shelters and families', 'See what is available near you, request what you can use today and follow it to your door.', 'recipient', 'Find food'],
                ['volunteer', 'Volunteer riders', 'Go online when you are free, take deliveries near you and earn points and badges.', 'rider', 'Volunteer'],
            ] as [$img, $title, $text, $role, $cta])
                <div class="col-md-4"><div class="audience d-flex flex-column">
                    <img src="/images/audience-{{ $img }}.svg" alt="">
                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <h3 class="h5 text-primary">{{ $title }}</h3>
                        <p class="text-muted">{{ $text }}</p>
                        <a class="fw-semibold mt-auto" href="{{ route('register', ['role' => $role]) }}">{{ $cta }}</a>
                    </div>
                </div></div>
            @endforeach
        </div>
    </div></section>

    <section class="band section" id="impact"><div class="container">
        <div class="section-head">
            <div class="eyebrow mb-2" style="color: #f9c9a8">Live impact</div>
            <h2>What our neighborhoods have saved</h2>
            <p class="mb-0" style="color: #dbe7d9">Totals from {{ number_format($stats['donations']) }} completed handovers, each confirmed with a one-time code.</p>
        </div>
        <div class="row g-4">
            @foreach ([[number_format($stats['meals']), 'Meals served', 'Portions that reached people instead of the bin.'], [number_format($stats['kg']).' kg', 'Food rescued', 'Weighed by portion size for each food category.'], [number_format($stats['co2']).' kg', 'CO₂e avoided', 'Estimated emissions from food that was not wasted.']] as [$n, $label, $text])
                <div class="col-md-4"><div class="story">
                    <div class="stat-value text-primary" style="font-size: 2.6rem">{{ $n }}</div>
                    <div class="fw-semibold">{{ $label }}</div>
                    <div class="text-muted small">{{ $text }}</div>
                </div></div>
            @endforeach
        </div>
    </div></section>

    <section class="section" id="faq"><div class="container">
        <div class="section-head">
            <div class="eyebrow text-coral mb-2">FAQ</div>
            <h2 class="text-primary">Everything you need to know before your first listing</h2>
        </div>
        <div class="row g-3 faq align-items-start">
            @foreach ([
                ['Who can donate food?', 'Restaurants, grocery stores, caterers and households. Every account is checked by our team before it can list food.', 4],
                ['Is it safe to receive?', 'Donors must give storage conditions, allergens and a safe-until time. Expired food cannot be claimed.', 4],
                ['Do I need a vehicle?', 'No. Recipients can ask for a volunteer rider if they cannot collect the food themselves.', 4],
                ['How is food shared fairly?', 'Requests are collected for a short window, then ranked by need, distance and how much each recipient has already received. Food close to expiry skips the window.', 12],
                ['How do I know the food reached someone?', 'The person receiving the food shows a one-time QR or 6-digit code. The donation is only completed when that code is confirmed.', 12],
            ] as $i => [$q, $a, $w])
                <div class="col-md-{{ $w }}"><details @if ($i === 0) open @endif><summary>{{ $q }} <i class="bi bi-chevron-down"></i></summary><p class="text-muted mt-2 mb-0">{{ $a }}</p></details></div>
            @endforeach
        </div>
    </div></section>

    <section class="band py-5"><div class="container py-3 d-flex flex-wrap align-items-center justify-content-between gap-4">
        <div style="max-width: 34rem">
            <h2 class="display-6 fw-bold">Ready to save food and build community?</h2>
            <p class="mb-0" style="color: #dbe7d9">Create an account, get verified, and make your first rescue.</p>
        </div>
        <a class="btn btn-coral btn-lg" href="{{ route('register') }}">Create an account</a>
    </div></section>
</main>
<footer class="site-footer"><div class="container">
    <div class="row g-4">
        <div class="col-md-6">
            <a class="rp-brand mb-3" href="{{ route('home') }}"><img src="/images/logo.svg" alt="">RePlate</a>
            <p class="small mb-0" style="max-width: 22rem">A real-time food rescue and redistribution network for Bangladesh.</p>
        </div>
        <div class="col-6 col-md-3"><div class="eyebrow mb-2" style="color: #9fb0a7">Learn</div><ul class="list-unstyled small d-grid gap-2">
            <li><a href="#how">How it works</a></li><li><a href="#who">Who it's for</a></li><li><a href="#impact">Impact</a></li><li><a href="#faq">FAQ</a></li></ul></div>
        <div class="col-6 col-md-3"><div class="eyebrow mb-2" style="color: #9fb0a7">Take part</div><ul class="list-unstyled small d-grid gap-2">
            <li><a href="{{ route('register', ['role' => 'donor']) }}">Donate food</a></li><li><a href="{{ route('register', ['role' => 'recipient']) }}">Receive food</a></li><li><a href="{{ route('register', ['role' => 'rider']) }}">Volunteer</a></li><li><a href="{{ route('login') }}">Log in</a></li></ul></div>
    </div>
    <div class="border-top mt-4 pt-3 small" style="border-color: #2b3836 !important">© {{ now()->year }} RePlate. Map data © OpenStreetMap contributors.</div>
</div></footer>
@endsection
