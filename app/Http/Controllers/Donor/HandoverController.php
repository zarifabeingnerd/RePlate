<?php

namespace App\Http\Controllers\Donor;

use App\Http\Controllers\Controller;
use App\Models\Allocation;
use App\Services\HandoverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Donor's pickups to hand over and self-pickup confirmation by OTP. */
class HandoverController extends Controller
{
    public function index(Request $request): View
    {
        $base = Allocation::with('listing', 'recipient.organization', 'deliveryTask.rider')
            ->whereHas('listing', fn ($q) => $q->where('donor_id', $request->user()->id));

        return view('donor.handovers.index', [
            'open' => (clone $base)->open()->orderBy('pickup_deadline')->get(),
            'recent' => (clone $base)->whereNotIn('status', ['awaiting_pickup', 'awaiting_rider', 'rider_assigned', 'in_transit'])
                ->latest('updated_at')->limit(20)->get(),
        ]);
    }

    public function confirm(Request $request, Allocation $allocation, HandoverService $handover): RedirectResponse
    {
        $this->authorize('confirmSelfPickup', $allocation);
        $data = $request->validate(['code' => ['required', 'digits:'.config('replate.otp.length')]]);

        $handover->confirmSelfPickup($allocation, $request->user(), $data['code']);

        return back()->with('success', 'Pickup confirmed — thank you for rescuing food!');
    }
}
