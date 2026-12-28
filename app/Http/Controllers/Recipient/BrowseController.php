<?php

namespace App\Http\Controllers\Recipient;

use App\Http\Controllers\Controller;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Services\MatchingService;
use App\Support\Geo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Live nearby listings with search, filters and map. */
class BrowseController extends Controller
{
    public function index(Request $request, MatchingService $matching): View
    {
        [$filters, $lat, $lng, $radius] = $this->params($request);

        return view('recipient.browse', [
            'listings' => $matching->nearbyListings($lat, $lng, $radius, $filters),
            'categories' => FoodCategory::active()->get(),
            'filters' => $filters + ['radius' => $radius],
            'center' => [$lat, $lng],
        ]);
    }

    /** Same results as JSON for live refresh and the map. */
    public function live(Request $request, MatchingService $matching): JsonResponse
    {
        [$filters, $lat, $lng, $radius] = $this->params($request);

        return response()->json($matching->nearbyListings($lat, $lng, $radius, $filters)->map(fn (FoodListing $l) => [
            'id' => $l->id,
            'title' => $l->title,
            'category' => $l->category->name,
            'donor' => $l->donor->displayName(),
            'remaining' => $l->quantity_remaining,
            'unit' => $l->unit->value,
            'expires_at' => $l->expires_at->toIso8601String(),
            'distance_km' => $l->distance_km,
            'lat' => $l->latitude,
            'lng' => $l->longitude,
            'in_window' => $l->inClaimWindow(),
            'url' => route('recipient.listings.show', $l),
        ])->values());
    }

    public function show(Request $request, FoodListing $listing, MatchingService $matching): View
    {
        $this->authorize('view', $listing);
        $user = $request->user()->load('recipientProfile');
        $listing->load('category', 'images', 'donor.organization');

        return view('recipient.listing', [
            'listing' => $listing,
            'distance' => Geo::distanceKm($user->latitude, $user->longitude, $listing->latitude, $listing->longitude),
            'myClaim' => $listing->claims()->where('recipient_id', $user->id)->with('allocation')->first(),
            'capacityLeft' => $matching->remainingCapacityMeals($user),
            'pendingCount' => $listing->claims()->where('status', 'pending')->count(),
            'donorRating' => $listing->donor->averageRating(),
        ]);
    }

    private function params(Request $request): array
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
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);
        $user = $request->user();

        return [
            collect($filters)->except(['radius', 'lat', 'lng'])->all(),
            isset($filters['lat']) ? (float) $filters['lat'] : $user->latitude,
            isset($filters['lng']) ? (float) $filters['lng'] : $user->longitude,
            (float) ($filters['radius'] ?? config('replate.matching.radius_km')),
        ];
    }
}
