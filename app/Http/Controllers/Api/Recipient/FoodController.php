<?php

namespace App\Http\Controllers\Api\Recipient;

use App\Enums\FulfillmentMethod;
use App\Http\Controllers\Api\AllocationController;
use App\Http\Controllers\Controller;
use App\Http\Resources\AllocationResource;
use App\Http\Resources\ClaimResource;
use App\Http\Resources\ListingResource;
use App\Models\Allocation;
use App\Models\Claim;
use App\Models\FoodListing;
use App\Services\AllocationService;
use App\Services\ImpactService;
use App\Services\MatchingService;
use App\Support\Geo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** Recipient home, nearby food, claims and history. */
class FoodController extends Controller
{
    public function home(Request $request, ImpactService $impact, MatchingService $matching): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => [
            'stats' => $impact->forRecipient($user),
            'capacity_left' => $matching->remainingCapacityMeals($user),
            'capacity' => $user->recipientProfile?->daily_capacity,
            'nearby' => ListingResource::collection($matching->nearbyListings($user->latitude, $user->longitude, (float) config('replate.matching.radius_km'))->take(6)),
            'open' => AllocationResource::collection(Allocation::open()->where('recipient_id', $user->id)->with(AllocationController::WITH)->orderBy('pickup_deadline')->get()),
            'pending' => ClaimResource::collection($user->claims()->where('status', 'pending')->with('listing.category', 'listing.images', 'listing.donor.organization', 'allocation')->latest()->get()),
        ]]);
    }

    public function index(Request $request, MatchingService $matching): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'category' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'min_qty' => ['nullable', 'integer', 'min:1'],
            'expires_within' => ['nullable', 'integer', 'min:1', 'max:72'],
            'dietary' => ['nullable', Rule::in(array_keys(FoodListing::DIETARY_TAGS))],
            'delivery' => ['nullable', 'in:yes,no'],
            'sort' => ['nullable', 'in:distance,expiry,quantity,newest'],
            'radius' => ['nullable', 'numeric', 'min:1', 'max:50'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
        ]);

        return ListingResource::collection($matching->nearbyListings(
            isset($filters['lat']) ? (float) $filters['lat'] : $request->user()->latitude,
            isset($filters['lng']) ? (float) $filters['lng'] : $request->user()->longitude,
            (float) ($filters['radius'] ?? config('replate.matching.radius_km')),
            collect($filters)->except(['radius', 'lat', 'lng'])->all(),
        ));
    }

    public function show(Request $request, FoodListing $listing, MatchingService $matching): JsonResponse
    {
        $this->authorize('view', $listing);
        $user = $request->user();
        $listing->load('category', 'images', 'donor.organization');
        $listing->distance_km = Geo::distanceKm($user->latitude, $user->longitude, $listing->latitude, $listing->longitude);
        $claim = $listing->claims()->where('recipient_id', $user->id)->with('allocation')->first();

        return response()->json(['data' => (new ListingResource($listing))->toArray($request) + [
            'my_claim' => $claim ? new ClaimResource($claim) : null,
            'can_claim' => ! $claim && $listing->isClaimable() && $user->can('claim', $listing),
            'capacity_left' => $matching->remainingCapacityMeals($user),
            'delivery_only' => $listing->needs_delivery || ! ($user->recipientProfile?->can_self_pickup ?? true),
            'waiting_requests' => $listing->claims()->where('status', 'pending')->count(),
            'donor_rating' => $listing->donor->averageRating(),
        ]]);
    }

    public function claim(Request $request, FoodListing $listing, AllocationService $allocation): JsonResponse
    {
        $this->authorize('claim', $listing);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'fulfillment_method' => ['nullable', Rule::enum(FulfillmentMethod::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $claim = $allocation->requestClaim(
            $listing, $request->user(), (int) $data['quantity'],
            isset($data['fulfillment_method']) ? FulfillmentMethod::from($data['fulfillment_method']) : null,
            $data['note'] ?? null,
        );

        return response()->json([
            'message' => $claim->allocation ? 'Allocated to you.' : 'Request received. Food is shared out when the request window closes.',
            'data' => new ClaimResource($claim),
        ], 201);
    }

    public function claims(Request $request): AnonymousResourceCollection
    {
        return ClaimResource::collection($request->user()->claims()
            ->with('listing.donor.organization', 'listing.category', 'listing.images', 'allocation')
            ->latest()->paginate(15));
    }

    public function cancelClaim(Request $request, Claim $claim, AllocationService $allocation): JsonResponse
    {
        $allocation->cancelClaim($claim, $request->user());

        return response()->json(['message' => 'Claim cancelled. The food was returned to the pool.']);
    }
}
