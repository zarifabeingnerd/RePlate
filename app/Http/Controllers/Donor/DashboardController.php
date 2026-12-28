<?php

namespace App\Http\Controllers\Donor;

use App\Http\Controllers\Controller;
use App\Models\Allocation;
use App\Models\FoodListing;
use App\Services\ImpactService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ImpactService $impact): View
    {
        $donor = $request->user();

        return view('donor.dashboard', [
            'stats' => $impact->forDonor($donor),
            'series' => $impact->monthlySeries($impact->donorCompleted($donor)),
            'active' => FoodListing::where('donor_id', $donor->id)->claimable()
                ->with('category', 'images')->withCount(['claims as pending_claims_count' => fn ($q) => $q->where('status', 'pending')])
                ->orderBy('expires_at')->limit(6)->get(),
            'handovers' => Allocation::open()->with('listing', 'recipient.organization', 'deliveryTask.rider')
                ->whereHas('listing', fn ($q) => $q->where('donor_id', $donor->id))
                ->orderBy('pickup_deadline')->limit(8)->get(),
        ]);
    }
}
