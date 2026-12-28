<?php

namespace App\Http\Controllers;

use App\Models\Allocation;
use App\Models\Rating;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function store(Request $request, Allocation $allocation): RedirectResponse
    {
        $this->authorize('rate', $allocation);
        $allocation->load('listing', 'deliveryTask');

        $data = $request->validate([
            'ratee_id' => ['required', 'integer'],
            'score' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $rateeId = (int) $data['ratee_id'];
        abort_unless(in_array($rateeId, $allocation->participantIds(), true) && $rateeId !== $request->user()->id, 422);

        if (Rating::where(['allocation_id' => $allocation->id, 'rater_id' => $request->user()->id, 'ratee_id' => $rateeId])->exists()) {
            return back()->with('error', 'You have already rated this person for this donation.');
        }

        Rating::create([
            'allocation_id' => $allocation->id,
            'rater_id' => $request->user()->id,
            'ratee_id' => $rateeId,
            'score' => $data['score'],
            'comment' => $data['comment'] ?? null,
        ]);

        return back()->with('success', 'Thanks for your rating!');
    }
}
