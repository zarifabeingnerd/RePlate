<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonationEvent;
use App\Models\FraudReport;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Services\ImpactService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ImpactService $impact): View
    {
        return view('admin.dashboard', [
            'stats' => $impact->platform(),
            'series' => $impact->monthlySeries($impact->allCompletedWithListings()),
            'pendingUsers' => User::where('status', 'pending')->with('organization')->latest()->limit(6)->get(),
            'pendingVerifications' => VerificationRequest::where('status', 'pending')->count(),
            'activeUsers' => User::active()->count(),
            'withoutDocument' => User::where('status', 'pending')->whereDoesntHave('verificationRequests', fn ($q) => $q->where('status', 'pending'))->count(),
            'reports' => FraudReport::whereIn('status', ['open', 'investigating'])->with('reporter', 'reportedUser')->latest()->limit(5)->get(),
            'activity' => DonationEvent::with('listing', 'actor')->latest('id')->limit(12)->get(),
            'topDonors' => $impact->topDonors(),
        ]);
    }
}
