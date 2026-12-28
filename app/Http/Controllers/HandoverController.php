<?php

namespace App\Http\Controllers;

use App\Services\HandoverService;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Landing page for a scanned handover QR code. The verifier (donor or
 * rider) must be signed in and be the right counterpart; they confirm
 * with one tap.
 */
class HandoverController extends Controller
{
    public function show(Request $request, string $token, OtpService $otp): View
    {
        $code = $otp->findByToken($token);
        abort_unless($code, 404);
        $code->load('allocation.listing', 'allocation.recipient', 'holder');

        return view('handover.scan', [
            'otp' => $code,
            'token' => $token,
            'allowed' => $otp->canVerify($code, $request->user()),
        ]);
    }

    public function confirm(Request $request, string $token, HandoverService $handover): RedirectResponse
    {
        $allocation = $handover->confirmByToken($token, $request->user());

        return redirect()->route('allocations.show', $allocation)->with('success', 'Handover confirmed.');
    }
}
