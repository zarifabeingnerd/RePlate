<?php

namespace App\Http\Controllers;

use App\Enums\ReportReason;
use App\Models\Allocation;
use App\Models\FoodListing;
use App\Models\FraudReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Users report fraud, safety issues or abuse; admins handle them. */
class FraudReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('reports.index', [
            'reports' => FraudReport::where('reporter_id', $request->user()->id)->latest()->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        $allocation = $request->filled('allocation') ? Allocation::with('listing', 'deliveryTask')->find($request->allocation) : null;
        if ($allocation) {
            $this->authorize('view', $allocation);
        }
        $listing = $request->filled('listing') ? FoodListing::find($request->listing) : $allocation?->listing;

        $people = $allocation
            ? collect([$allocation->listing->donor, $allocation->recipient, $allocation->deliveryTask?->rider])
                ->filter()->reject(fn ($u) => $u->id === $request->user()->id)->values()
            : collect($listing ? [$listing->donor] : [])->reject(fn ($u) => $u->id === $request->user()->id)->values();

        return view('reports.create', compact('allocation', 'listing', 'people'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'reported_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'food_listing_id' => ['nullable', 'integer', 'exists:food_listings,id'],
            'allocation_id' => ['nullable', 'integer', 'exists:allocations,id'],
        ]);

        if (! empty($data['allocation_id'])) {
            $this->authorize('view', Allocation::findOrFail($data['allocation_id']));
        }
        abort_if(($data['reported_user_id'] ?? null) == $request->user()->id, 422, 'You cannot report yourself.');

        FraudReport::create($data + ['reporter_id' => $request->user()->id]);

        return redirect()->route('reports.index')->with('success', 'Report submitted. Our team will review it.');
    }
}
