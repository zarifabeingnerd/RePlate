{{-- Claimable listings near the volunteer, read only. Expects $food. --}}
@if ($food->isEmpty())
    <div class="card"><div class="card-body"><x-empty icon="basket" title="No new food nearby">Food appears here as soon as a donor lists it.</x-empty></div></div>
@else
    <div class="card">
        <div class="list-group list-group-flush">
            @foreach ($food as $l)
                <div class="list-group-item d-flex gap-3">
                    <img src="{{ $l->coverUrl() ?: '/images/food-placeholder.svg' }}" alt="" width="56" height="56" class="rounded flex-shrink-0" style="object-fit:cover">
                    <div class="flex-grow-1 small">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <h3 class="h6 mb-0">{{ $l->title }}</h3>
                            <x-status :status="$l->status" />
                        </div>
                        <div class="text-muted">{{ $l->category->name }} · {{ $l->donor->displayName() }}</div>
                        <div><i class="bi bi-geo-alt"></i> {{ $l->pickup_address }}@if ($l->distance_km !== null) · {{ round($l->distance_km, 1) }} km away @endif</div>
                        <div class="d-flex flex-wrap column-gap-3">
                            <span><i class="bi bi-box-seam"></i> {{ $l->quantity_remaining }} of {{ $l->quantity }} {{ $l->unit->value }} left</span>
                            <span><i class="bi bi-clock"></i> Expires in <x-countdown :to="$l->expires_at" /></span>
                            <span><i class="bi bi-thermometer-half"></i> {{ $l->storage_condition?->label() }}</span>
                        </div>
                        <div class="text-amber">
                            @if ($l->pending_claims_count)
                                {{ $l->pending_claims_count }} {{ \Illuminate\Support\Str::plural('request', $l->pending_claims_count) }} being decided
                            @else
                                Waiting for a recipient
                            @endif
                            · {{ $l->needs_delivery ? 'needs a volunteer' : 'recipient may collect it' }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="card-footer bg-transparent small text-muted">You can accept a delivery once a recipient is given the food. It then moves to “Ready to deliver”.</div>
    </div>
@endif
