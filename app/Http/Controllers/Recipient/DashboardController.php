<?php

namespace App\Http\Controllers\Recipient;

use App\Http\Controllers\Controller;
use App\Models\Allocation;
use App\Services\ImpactService;
use App\Services\MatchingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ImpactService $impact, MatchingService $matching): View
    {
        $user = $request->user()->load('recipientProfile');

        return view('recipient.dashboard', [
            'stats' => $impact->forRecipient($user),
            'capacityLeft' => $matching->remainingCapacityMeals($user),
            'nearby' => $matching->nearbyListings($user->latitude, $user->longitude, config('replate.matching.radius_km'))->take(6),
            'open' => Allocation::open()->where('recipient_id', $user->id)
                ->with('listing.donor.organization', 'deliveryTask.rider')->orderBy('pickup_deadline')->get(),
            'pending' => $user->claims()->where('status', 'pending')->with('listing')->latest()->get(),
        ]);
    }
}
