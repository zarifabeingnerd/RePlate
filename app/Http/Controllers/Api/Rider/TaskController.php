<?php

namespace App\Http\Controllers\Api\Rider;

use App\Http\Controllers\Controller;
use App\Http\Resources\ListingResource;
use App\Http\Resources\TaskResource;
use App\Models\DeliveryTask;
use App\Models\User;
use App\Services\DeliveryService;
use App\Services\ImpactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaskController extends Controller
{
    private const WITH = ['allocation.listing.donor.organization', 'allocation.listing.category', 'allocation.listing.images', 'allocation.recipient.organization'];

    public function __construct(private DeliveryService $delivery) {}

    public function home(Request $request, ImpactService $impact): JsonResponse
    {
        $rider = $request->user()->load('riderProfile');

        return response()->json(['data' => [
            'stats' => $impact->forRider($rider),
            'is_available' => (bool) $rider->riderProfile?->is_available,
            'max_active' => DeliveryService::MAX_ACTIVE_TASKS,
            'active' => TaskResource::collection($this->activeTasks($rider)),
            'available' => TaskResource::collection($this->delivery->availableTasks($rider)->load('allocation.listing.images')),
            'food' => ListingResource::collection($this->delivery->nearbyFood($rider)),
        ]]);
    }

    public function availability(Request $request): JsonResponse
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

        return response()->json([
            'message' => $profile->is_available ? 'You are online and will receive nearby tasks.' : 'You are offline.',
            'is_available' => $profile->is_available,
        ]);
    }

    public function history(Request $request): AnonymousResourceCollection
    {
        return TaskResource::collection(DeliveryTask::where('rider_id', $request->user()->id)
            ->whereIn('status', ['delivered', 'cancelled'])->with(self::WITH)->latest('updated_at')->paginate(15));
    }

    public function show(Request $request, DeliveryTask $task): TaskResource
    {
        $this->authorize('view', $task);

        return new TaskResource($task->load(self::WITH));
    }

    public function accept(Request $request, DeliveryTask $task): JsonResponse
    {
        $this->authorize('view', $task);
        $task = $this->delivery->accept($task, $request->user());

        return $this->respond($task, 'Task accepted. Head to the pickup point.');
    }

    public function reject(Request $request, DeliveryTask $task): JsonResponse
    {
        $this->authorize('view', $task);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $this->delivery->reject($task, $request->user(), $data['reason'] ?? null);

        return response()->json(['message' => 'Task declined.']);
    }

    public function pickup(Request $request, DeliveryTask $task): JsonResponse
    {
        $task = $this->delivery->confirmPickup($this->mine($request, $task), $request->user(), $this->code($request));

        return $this->respond($task, 'Pickup confirmed. Deliver to the recipient next.');
    }

    public function deliver(Request $request, DeliveryTask $task): JsonResponse
    {
        $task = $this->delivery->confirmDelivery($this->mine($request, $task), $request->user(), $this->code($request));

        return $this->respond($task, "Delivered! +{$task->points_awarded} points.");
    }

    private function mine(Request $request, DeliveryTask $task): DeliveryTask
    {
        $this->authorize('act', $task);

        return $task;
    }

    private function code(Request $request): string
    {
        return $request->validate(['code' => ['required', 'digits:'.config('replate.otp.length')]])['code'];
    }

    private function respond(DeliveryTask $task, string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'data' => new TaskResource($task->fresh(self::WITH))]);
    }

    private function activeTasks(User $rider)
    {
        return DeliveryTask::where('rider_id', $rider->id)->whereIn('status', ['accepted', 'picked_up'])->with(self::WITH)->get();
    }
}
