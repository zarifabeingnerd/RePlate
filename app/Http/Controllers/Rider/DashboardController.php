<?php

namespace App\Http\Controllers\Rider;

use App\Http\Controllers\Controller;
use App\Models\DeliveryTask;
use App\Services\DeliveryService;
use App\Services\ImpactService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ImpactService $impact, DeliveryService $delivery): View
    {
        $rider = $request->user()->load('riderProfile', 'badges');

        return view('rider.dashboard', [
            'stats' => $impact->forRider($rider),
            'active' => DeliveryTask::where('rider_id', $rider->id)->whereIn('status', ['accepted', 'picked_up'])
                ->with('allocation.listing.donor.organization', 'allocation.recipient.organization')->get(),
            'available' => $delivery->availableTasks($rider)->take(5),
            'food' => $delivery->nearbyFood($rider),
        ]);
    }
}
