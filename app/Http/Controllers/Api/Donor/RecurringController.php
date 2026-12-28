<?php

namespace App\Http\Controllers\Api\Donor;

use App\Enums\QuantityUnit;
use App\Enums\RecurrenceFrequency;
use App\Enums\StorageCondition;
use App\Http\Controllers\Controller;
use App\Http\Resources\RecurringResource;
use App\Models\FoodCategory;
use App\Models\RecurringDonation;
use App\Services\RecurringDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecurringController extends Controller
{
    public function __construct(private RecurringDonationService $service) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return RecurringResource::collection($request->user()->recurringDonations()->with('category')->withCount('listings')->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $rd = new RecurringDonation($this->validated($request));
        $rd->donor_id = $request->user()->id;
        $this->service->schedule($rd);

        return response()->json(['message' => 'Recurring donation scheduled.', 'data' => new RecurringResource($rd)], 201);
    }

    public function update(Request $request, RecurringDonation $recurring): JsonResponse
    {
        $this->own($request, $recurring);
        $recurring->fill($this->validated($request));
        $this->service->schedule($recurring);

        return response()->json(['message' => 'Recurring donation updated.', 'data' => new RecurringResource($recurring)]);
    }

    public function toggle(Request $request, RecurringDonation $recurring): JsonResponse
    {
        $this->own($request, $recurring);
        $recurring->is_active = ! $recurring->is_active;
        $this->service->schedule($recurring);

        return response()->json(['message' => $recurring->is_active ? 'Resumed.' : 'Paused.', 'data' => new RecurringResource($recurring)]);
    }

    public function destroy(Request $request, RecurringDonation $recurring): JsonResponse
    {
        $this->own($request, $recurring);
        $recurring->delete();

        return response()->json(['message' => 'Recurring donation deleted. Existing listings are kept.']);
    }

    private function own(Request $request, RecurringDonation $rd): void
    {
        abort_unless($rd->donor_id === $request->user()->id, 403);
    }

    /** Keep in step with the web Donor\RecurringDonationController. */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'food_category_id' => ['required', Rule::exists('food_categories', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'unit' => ['required', Rule::enum(QuantityUnit::class)],
            'storage_condition' => ['required', Rule::enum(StorageCondition::class)],
            'frequency' => ['required', Rule::enum(RecurrenceFrequency::class)],
            'days_of_week' => ['nullable', 'required_if:frequency,weekly', 'array'],
            'days_of_week.*' => ['integer', 'between:0,6'],
            'publish_time' => ['required', 'date_format:H:i'],
            'shelf_life_hours' => ['required', 'integer', 'min:1', 'max:72'],
            'pickup_address' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $category = FoodCategory::find($data['food_category_id']);
        if ($category?->max_shelf_hours && $data['shelf_life_hours'] > $category->max_shelf_hours) {
            throw ValidationException::withMessages([
                'shelf_life_hours' => "For food-safety, {$category->name} must be consumed within {$category->max_shelf_hours} hours.",
            ]);
        }

        return $data + [
            'needs_delivery' => $request->boolean('needs_delivery'),
            'is_active' => $request->boolean('is_active', true),
            'days_of_week' => $data['frequency'] === 'weekly' ? array_map('intval', $data['days_of_week'] ?? []) : null,
        ];
    }
}
