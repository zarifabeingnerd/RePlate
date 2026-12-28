<?php

namespace App\Http\Controllers\Rider;

use App\Http\Controllers\Controller;
use App\Models\DeliveryTask;
use App\Services\DeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(private DeliveryService $delivery) {}

    public function index(Request $request): View
    {
        $rider = $request->user()->load('riderProfile');

        return view('rider.tasks.index', [
            'available' => $this->delivery->availableTasks($rider),
            'food' => $this->delivery->nearbyFood($rider),
            'mine' => DeliveryTask::where('rider_id', $rider->id)->whereIn('status', ['accepted', 'picked_up'])
                ->with('allocation.listing.donor.organization', 'allocation.recipient.organization')->get(),
            'profile' => $rider->riderProfile,
        ]);
    }

    public function history(Request $request): View
    {
        return view('rider.tasks.history', [
            'tasks' => DeliveryTask::where('rider_id', $request->user()->id)
                ->whereIn('status', ['delivered', 'cancelled'])
                ->with('allocation.listing.donor.organization', 'allocation.recipient.organization')
                ->latest('updated_at')->paginate(15),
        ]);
    }

    public function show(Request $request, DeliveryTask $task): View
    {
        $this->authorize('view', $task);
        $task->load('allocation.listing.donor.organization', 'allocation.listing.category', 'allocation.recipient.organization', 'rider');

        return view('rider.tasks.show', ['task' => $task, 'profile' => $request->user()->riderProfile]);
    }

    public function accept(Request $request, DeliveryTask $task): RedirectResponse
    {
        $this->authorize('view', $task);
        $this->delivery->accept($task, $request->user());

        return redirect()->route('rider.tasks.show', $task)->with('success', 'Task accepted. Head to the pickup point.');
    }

    public function reject(Request $request, DeliveryTask $task): RedirectResponse
    {
        $this->authorize('view', $task);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $this->delivery->reject($task, $request->user(), $data['reason'] ?? null);

        return redirect()->route('rider.tasks.index')->with('success', 'Task declined.');
    }

    public function pickup(Request $request, DeliveryTask $task): RedirectResponse
    {
        $this->authorize('act', $task);
        $data = $request->validate(['code' => ['required', 'digits:'.config('replate.otp.length')]]);
        $this->delivery->confirmPickup($task, $request->user(), $data['code']);

        return back()->with('success', 'Pickup confirmed. Deliver to the recipient next.');
    }

    public function deliver(Request $request, DeliveryTask $task): RedirectResponse
    {
        $this->authorize('act', $task);
        $data = $request->validate(['code' => ['required', 'digits:'.config('replate.otp.length')]]);
        $task = $this->delivery->confirmDelivery($task, $request->user(), $data['code']);

        return back()->with('success', "Delivered! +{$task->points_awarded} points.");
    }
}
