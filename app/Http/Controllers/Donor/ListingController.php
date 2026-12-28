<?php

namespace App\Http\Controllers\Donor;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Donor\ListingRequest;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Services\AllocationService;
use App\Services\ListingService;
use App\Services\MatchingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function __construct(private ListingService $listings) {}

    /** Donation history and tracking (filterable by status). */
    public function index(Request $request): View
    {
        $request->validate(['status' => ['nullable', Rule::enum(ListingStatus::class)]]);

        $listings = FoodListing::where('donor_id', $request->user()->id)
            ->with('category', 'images')
            ->withCount(['claims as pending_claims_count' => fn ($q) => $q->where('status', 'pending')])
            ->withSum(['allocations as meals_saved' => fn ($q) => $q->where('status', 'completed')], 'meals_saved')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $term) => $q->where('title', 'like', '%'.$term.'%'))
            ->latest()->paginate(12)->withQueryString();

        return view('donor.listings.index', compact('listings'));
    }

    public function create(Request $request): View
    {
        return view('donor.listings.create', [
            'categories' => FoodCategory::active()->get(),
            'listing' => new FoodListing([
                'pickup_address' => $request->user()->organization?->address ?? $request->user()->address,
                'latitude' => $request->user()->latitude,
                'longitude' => $request->user()->longitude,
            ]),
        ]);
    }

    public function store(ListingRequest $request): RedirectResponse
    {
        $listing = $this->listings->create($request->user(), $request->listingData(), $request->file('images', []));

        return redirect()->route('donor.listings.show', $listing)->with('success', 'Your food is listed. Nearby recipients have been notified.');
    }

    public function show(Request $request, FoodListing $listing, MatchingService $matching): View
    {
        abort_unless($listing->donor_id === $request->user()->id, 403);

        $listing->load(['category', 'images', 'claims.recipient.organization', 'claims.recipient.recipientProfile',
            'allocations.recipient.organization', 'allocations.deliveryTask.rider', 'events.actor']);

        return view('donor.listings.show', [
            'listing' => $listing,
            'matches' => $listing->isClaimable() ? $matching->rankRecipients($listing, 5) : collect(),
        ]);
    }

    public function edit(Request $request, FoodListing $listing): View
    {
        $this->authorize('update', $listing);

        return view('donor.listings.edit', ['listing' => $listing->load('images'), 'categories' => FoodCategory::active()->get()]);
    }

    public function update(ListingRequest $request, FoodListing $listing): RedirectResponse
    {
        $this->authorize('update', $listing);
        $this->listings->update($listing, $request->listingData(), $request->file('images', []));

        return redirect()->route('donor.listings.show', $listing)->with('success', 'Listing updated.');
    }

    public function cancel(Request $request, FoodListing $listing): RedirectResponse
    {
        $this->authorize('cancel', $listing);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $this->listings->cancel($listing, $request->user(), $data['reason'] ?? 'Cancelled by donor');

        return redirect()->route('donor.listings.show', $listing)->with('success', 'Listing cancelled.');
    }

    /** Close the claim window early and allocate pending claims now. */
    public function allocateNow(Request $request, FoodListing $listing, AllocationService $allocation): RedirectResponse
    {
        $this->authorize('update', $listing);
        if (! $listing->isClaimable()) {
            return back()->with('error', 'This listing is not open for allocation.');
        }
        $created = $allocation->processListing($listing, $request->user());

        return back()->with('success', $created->isEmpty()
            ? 'No pending claims to allocate. New claims will now be allocated instantly.'
            : 'Allocated to '.$created->count().' recipient(s) by priority.');
    }
}
