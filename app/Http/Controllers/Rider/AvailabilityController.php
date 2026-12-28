<?php

namespace App\Http\Controllers\Rider;

use App\Http\Controllers\Controller;
use App\Services\RewardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    /** Go online/offline, optionally sharing current location. */
    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'is_available' => ['required', 'boolean'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $profile = $request->user()->riderProfile()->firstOrCreate([]);
        $profile->is_available = (bool) $data['is_available'];
        if (isset($data['latitude'], $data['longitude'])) {
            $profile->current_latitude = $data['latitude'];
            $profile->current_longitude = $data['longitude'];
            $profile->location_updated_at = now();
        }
        $profile->save();

        if ($request->expectsJson()) {
            return response()->json(['is_available' => $profile->is_available]);
        }

        return back()->with('success', $profile->is_available ? 'You are online and will receive nearby tasks.' : 'You are offline.');
    }

    public function rewards(Request $request, RewardService $rewards): View
    {
        $rider = $request->user()->load('riderProfile');

        return view('rider.rewards', ['progress' => $rewards->progress($rider), 'points' => $rider->riderProfile?->points ?? 0]);
    }
}
