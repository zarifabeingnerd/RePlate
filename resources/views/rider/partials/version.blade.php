{{-- Changes whenever something the volunteer sees changes. Expects $tasks and $food. --}}
{{ md5(json_encode([
    $tasks->map(fn ($t) => [$t->id, $t->status, $t->allocation->status, $t->allocation->pickup_deadline?->timestamp]),
    $food->map(fn ($l) => [$l->id, $l->quantity_remaining, $l->pending_claims_count, $l->updated_at?->timestamp]),
])) }}