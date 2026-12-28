<?php

namespace App\Http\Controllers\Api;

use App\Enums\ReportReason;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReportResource;
use App\Models\Allocation;
use App\Models\FraudReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return ReportResource::collection(FraudReport::where('reporter_id', $request->user()->id)->with('listing')->latest()->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'reported_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'food_listing_id' => ['nullable', 'integer', 'exists:food_listings,id'],
            'allocation_id' => ['nullable', 'integer', 'exists:allocations,id'],
        ]);
        if (! empty($data['allocation_id'])) {
            $this->authorize('view', Allocation::findOrFail($data['allocation_id']));
        }
        abort_if(($data['reported_user_id'] ?? null) == $request->user()->id, 422, 'You cannot report yourself.');

        FraudReport::create($data + ['reporter_id' => $request->user()->id]);

        return response()->json(['message' => 'Report submitted. Our team will review it.'], 201);
    }
}
