<?php

namespace App\Http\Controllers;

use App\Models\Allocation;
use App\Models\Rating;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The donation "room": status timeline, handover code (for its holder),
 * map, messages, ratings and reporting — shared by donor, recipient,
 * rider and admin.
 */
class AllocationController extends Controller
{
    public function show(Request $request, Allocation $allocation, OtpService $otp): View
    {
        $this->authorize('view', $allocation);
        $user = $request->user();

        $allocation->load([
            'listing.donor.organization', 'listing.category', 'listing.images', 'recipient.organization',
            'deliveryTask.rider', 'messages.sender', 'claim',
        ]);

        $heldCode = $otp->heldBy($allocation, $user);

        return view('allocations.show', [
            'allocation' => $allocation,
            'heldCode' => $heldCode?->isUsable() ? $heldCode : null,
            'qrSvg' => $heldCode?->isUsable() ? $otp->qrSvg($heldCode) : null,
            'events' => $allocation->listing->events()->where(fn ($q) => $q->where('allocation_id', $allocation->id)->orWhereNull('allocation_id'))->with('actor')->get(),
            'myRatings' => Rating::where('allocation_id', $allocation->id)->where('rater_id', $user->id)->pluck('ratee_id')->all(),
            'rateable' => $this->rateableParties($allocation, $user->id),
        ]);
    }

    /** Polled by the detail page to refresh status without reload. */
    public function live(Request $request, Allocation $allocation): JsonResponse
    {
        $this->authorize('view', $allocation);
        $allocation->load('deliveryTask.rider');

        return response()->json([
            'status' => $allocation->status->value,
            'status_label' => $allocation->status->label(),
            'task_status' => $allocation->deliveryTask?->status->value,
            'rider' => $allocation->deliveryTask?->rider?->name,
            'pickup_deadline' => $allocation->pickup_deadline?->toIso8601String(),
        ]);
    }

    private function rateableParties(Allocation $allocation, int $userId): array
    {
        if ($allocation->status->value !== 'completed' || ! $allocation->isParticipant(User::find($userId))) {
            return [];
        }

        return collect([
            $allocation->listing->donor,
            $allocation->recipient,
            $allocation->deliveryTask?->rider,
        ])->filter()->reject(fn ($u) => $u->id === $userId)->values()->all();
    }
}
