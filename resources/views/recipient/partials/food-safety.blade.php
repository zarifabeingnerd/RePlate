{{-- Food-safety summary for a listing. Expects $listing. --}}
<dl class="row small mb-0">
    <dt class="col-sm-5">Expires</dt>
    <dd class="col-sm-7"><x-countdown :to="$listing->expires_at" /> <span class="text-muted">({{ $listing->expires_at->format('M j, g:i A') }})</span></dd>

    @if ($listing->prepared_at)
        <dt class="col-sm-5">Prepared</dt>
        <dd class="col-sm-7">{{ $listing->prepared_at->format('M j, g:i A') }}</dd>
    @endif

    <dt class="col-sm-5">Storage</dt>
    <dd class="col-sm-7"><i class="bi bi-thermometer-half"></i> {{ $listing->storage_condition?->label() ?? 'Not specified' }}</dd>

    <dt class="col-sm-5">Allergens</dt>
    <dd class="col-sm-7">
        @if (filled($listing->allergens))
            <span class="text-danger"><i class="bi bi-exclamation-triangle"></i> {{ $listing->allergens }}</span>
        @else
            <span class="text-muted">None declared by the donor</span>
        @endif
    </dd>

    <dt class="col-sm-5">Dietary</dt>
    <dd class="col-sm-7 mb-0">
        @forelse ($listing->dietary_tags ?? [] as $tag)
            <span class="badge pill-off">{{ \App\Models\FoodListing::DIETARY_TAGS[$tag] ?? $tag }}</span>
        @empty
            <span class="text-muted">No tags</span>
        @endforelse
    </dd>
</dl>
