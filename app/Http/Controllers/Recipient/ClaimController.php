<?php

namespace App\Http\Controllers\Recipient;

use App\Enums\FulfillmentMethod;
use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\FoodListing;
use App\Services\AllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClaimController extends Controller
{
    public function __construct(private AllocationService $allocation) {}

    /** Claims and received donations (history). */
    public function index(Request $request): View
    {
        return view('recipient.claims', [
            'claims' => $request->user()->claims()
                ->with('listing.donor.organization', 'listing.category', 'allocation.deliveryTask')
                ->latest()->paginate(15),
        ]);
    }

    public function store(Request $request, FoodListing $listing): RedirectResponse
    {
        $this->authorize('claim', $listing);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'fulfillment_method' => ['nullable', Rule::enum(FulfillmentMethod::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $claim = $this->allocation->requestClaim(
            $listing,
            $request->user(),
            (int) $data['quantity'],
            isset($data['fulfillment_method']) ? FulfillmentMethod::from($data['fulfillment_method']) : null,
            $data['note'] ?? null,
        );

        if ($claim->allocation) {
            return redirect()->route('allocations.show', $claim->allocation)->with('success', 'Allocated! Your pickup code is below.');
        }

        return redirect()->route('recipient.listings.show', $listing)
            ->with('success', 'Request received. Allocation happens fairly when the claim window closes at '
                .$claim->listing->claim_window_ends_at?->format('g:i A').'.');
    }

    public function cancel(Request $request, Claim $claim): RedirectResponse
    {
        $this->allocation->cancelClaim($claim, $request->user());

        return back()->with('success', 'Claim cancelled. The food was returned to the pool.');
    }
}
