@props(['listing', 'href', 'photo' => true])
<div class="card listing-card h-100">
    @if ($photo)<img src="{{ $listing->coverUrl() ?: '/images/food-placeholder.svg' }}" class="card-img-top" alt="">@endif
    <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
            <x-status :status="$listing->status" />
            <span class="small fw-semibold text-nowrap"><i class="bi bi-clock"></i> <x-countdown :to="$listing->expires_at" /></span>
        </div>
        <h3 class="h6 mb-1"><a href="{{ $href }}" class="stretched-link text-decoration-none text-reset">{{ $listing->title }}</a></h3>
        <div class="small text-muted">{{ $listing->category->name }} · {{ $listing->donor->displayName() }}</div>
        <div class="small d-flex flex-wrap gap-3 mt-auto pt-2">
            <span><i class="bi bi-box-seam"></i> {{ $listing->quantity_remaining }} of {{ $listing->quantity }} {{ $listing->unit->value }}</span>
            @isset($listing->distance_km)<span><i class="bi bi-geo-alt"></i> {{ $listing->distance_km }} km</span>@endisset
        </div>
        @if ($listing->inClaimWindow())
            <div class="small text-amber mt-2"><i class="bi bi-hourglass-split"></i> Fair-share window closes <x-countdown :to="$listing->claim_window_ends_at" expired="now" /></div>
        @endif
    </div>
</div>
