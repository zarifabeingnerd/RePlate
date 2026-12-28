<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AllocationStatus;
use App\Http\Controllers\Controller;
use App\Models\Allocation;
use App\Services\AllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Monitor pickups and deliveries; intervene when something is stuck. */
class DeliveryController extends Controller
{
    public function index(Request $request): View
    {
        $scope = $request->query('scope', 'open');

        return view('admin.deliveries.index', [
            'allocations' => Allocation::with('listing.donor.organization', 'recipient.organization', 'deliveryTask.rider')
                ->when($scope === 'open', fn ($q) => $q->open())
                ->when($scope === 'failed', fn ($q) => $q->whereIn('status', ['failed', 'cancelled']))
                ->when($scope === 'completed', fn ($q) => $q->completed())
                ->latest()->paginate(25)->withQueryString(),
            'scope' => $scope,
        ]);
    }

    public function cancel(Request $request, Allocation $allocation, AllocationService $service): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $service->release($allocation, AllocationStatus::Cancelled, 'Cancelled by admin: '.$data['reason'], $request->user());

        return back()->with('success', 'Allocation cancelled.');
    }
}
