<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Models\FoodListing;
use App\Services\DonationEventLogger;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['status' => ['nullable', Rule::enum(ListingStatus::class)]]);

        return view('admin.listings.index', [
            'listings' => FoodListing::withTrashed()->with('donor.organization', 'category')
                ->withCount('claims', 'allocations')
                ->when($request->status, fn ($q, $s) => $q->where('status', $s))
                ->when($request->q, fn ($q, $t) => $q->where('title', 'like', "%{$t}%"))
                ->latest()->paginate(20)->withQueryString(),
            'counts' => FoodListing::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(FoodListing $listing): View
    {
        $listing->load('donor.organization', 'category', 'images', 'claims.recipient', 'allocations.recipient', 'allocations.deliveryTask.rider', 'events.actor');

        return view('admin.listings.show', compact('listing'));
    }

    public function cancel(Request $request, FoodListing $listing, ListingService $listings): RedirectResponse
    {
        abort_if($listing->trashed(), 422, 'Deleted listings cannot be changed.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $listings->cancel($listing, $request->user(), 'Removed by admin: '.$data['reason']);

        return back()->with('success', 'Listing removed.');
    }

    /** Flag a listing as disputed (e.g. after a report) or resolve it. */
    public function dispute(Request $request, FoodListing $listing, DonationEventLogger $events): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', 'in:open,resolve'], 'note' => ['nullable', 'string', 'max:500']]);

        abort_if($listing->trashed(), 422, 'Deleted listings cannot be changed.');
        $disputable = [ListingStatus::Available, ListingStatus::PartiallyAllocated, ListingStatus::Allocated, ListingStatus::Completed];

        if ($data['action'] === 'open') {
            if (! in_array($listing->status, $disputable, true)) {
                return back()->with('error', 'Only active or completed listings can be disputed.');
            }
            $events->log($listing, 'dispute_opened', $request->user(), meta: ['previous_status' => $listing->status->value, 'note' => $data['note'] ?? null]);
            $listing->status = ListingStatus::Disputed;
        } else {
            if ($listing->status !== ListingStatus::Disputed) {
                return back()->with('error', 'This listing is not disputed.');
            }
            $previous = $listing->events()->where('event', 'dispute_opened')->latest('id')->first()?->meta['previous_status'] ?? 'completed';
            $listing->status = ListingStatus::from($previous);
            $events->log($listing, 'dispute_resolved', $request->user(), meta: ['note' => $data['note'] ?? null]);
        }
        $listing->save();

        return back()->with('success', 'Listing status updated.');
    }
}
