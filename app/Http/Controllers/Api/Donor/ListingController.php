<?php

namespace App\Http\Controllers\Api\Donor;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListingRequest;
use App\Http\Resources\ClaimResource;
use App\Http\Resources\ListingResource;
use App\Models\FoodListing;
use App\Services\AllocationService;
use App\Services\ListingService;
use App\Services\MatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ListingController extends Controller
{
    public function __construct(private ListingService $listings) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['status' => ['nullable', Rule::enum(ListingStatus::class)], 'q' => ['nullable', 'string', 'max:100']]);

        return ListingResource::collection(FoodListing::where('donor_id', $request->user()->id)
            ->with('category', 'images', 'donor.organization')
            ->withCount(['claims as pending_claims_count' => fn ($q) => $q->where('status', 'pending')])
            ->withSum(['allocations as meals_saved' => fn ($q) => $q->where('status', 'completed')], 'meals_saved')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $term) => $q->where('title', 'like', '%'.$term.'%'))
            ->latest()->paginate(15));
    }

    public function store(ListingRequest $request): JsonResponse
    {
        $listing = $this->listings->create($request->user(), $request->listingData(), $request->file('images', []));

        return $this->respond($listing, 'Your food is listed. Nearby recipients have been notified.', 201);
    }

    public function show(Request $request, FoodListing $listing, MatchingService $matching): JsonResponse
    {
        abort_unless($listing->donor_id === $request->user()->id, 403);
        $listing->load('category', 'images', 'donor.organization', 'claims.recipient.organization', 'claims.allocation', 'events.actor.organization');

        return response()->json(['data' => (new ListingResource($listing))->toArray($request) + [
            'claims' => ClaimResource::collection($listing->claims),
            'matches' => ($listing->isClaimable() ? $matching->rankRecipients($listing, 5) : collect())->map(fn (array $m) => [
                'id' => $m['user']->id,
                'name' => $m['user']->displayName(),
                'type' => $m['user']->recipientProfile?->recipient_type?->label(),
                'distance_km' => round($m['distance_km'], 1),
                'score' => $m['score'],
            ])->values(),
            'events' => $listing->events->map(fn ($e) => ['label' => $e->label(), 'actor' => $e->actor?->displayName(), 'at' => $e->created_at->toIso8601String()]),
        ]]);
    }

    public function update(ListingRequest $request, FoodListing $listing): JsonResponse
    {
        $this->authorize('update', $listing);
        $this->listings->update($listing, $request->listingData(), $request->file('images', []));

        return $this->respond($listing->fresh(), 'Listing updated.');
    }

    public function cancel(Request $request, FoodListing $listing): JsonResponse
    {
        $this->authorize('cancel', $listing);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $this->listings->cancel($listing, $request->user(), $data['reason'] ?? 'Cancelled by donor');

        return response()->json(['message' => 'Listing cancelled.']);
    }

    public function allocateNow(Request $request, FoodListing $listing, AllocationService $allocation): JsonResponse
    {
        $this->authorize('update', $listing);
        abort_unless($listing->isClaimable(), 422, 'This listing is not open for allocation.');
        $created = $allocation->processListing($listing, $request->user());

        return response()->json(['message' => $created->isEmpty()
            ? 'No pending claims to allocate. New claims will now be allocated instantly.'
            : 'Allocated to '.$created->count().' recipient(s) by priority.']);
    }

    /** Several items that share one pickup point and time. */
    public function bulk(Request $request): JsonResponse
    {
        $request->merge(ListingRequest::localDates($request->all()));
        $rules = ListingRequest::pickupRules() + ['items' => ['required', 'array', 'min:2', 'max:20']];
        foreach (ListingRequest::itemRules('items.*.') as $field => $rule) {
            $rules[$field] = $rule;
        }
        $validator = Validator::make($request->all(), $rules, [
            'items.min' => 'A bulk donation needs at least two items (use the single form otherwise).',
        ]);
        $validator->after(fn ($v) => ListingRequest::checkShelfLife(
            $v, $request->all(), collect($request->input('items', []))->pluck('food_category_id')->all()
        ));
        $data = $validator->validate();

        $created = $this->listings->createBulk(
            $request->user(),
            collect($data)->only(array_keys(ListingRequest::pickupRules()))->put('needs_delivery', $request->boolean('needs_delivery'))->all(),
            collect($data['items'])->map(fn ($i) => $i + ['dietary_tags' => $i['dietary_tags'] ?? []])->all(),
        );

        return response()->json(['message' => $created->count().' items listed as one bulk donation.'], 201);
    }

    private function respond(FoodListing $listing, string $message, int $status = 200): JsonResponse
    {
        return response()->json(['message' => $message, 'data' => new ListingResource($listing->load('category', 'images', 'donor.organization'))], $status);
    }
}
