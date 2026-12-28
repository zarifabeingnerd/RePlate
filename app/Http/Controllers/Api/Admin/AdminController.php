<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\AllocationStatus;
use App\Enums\ListingStatus;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Api\AllocationController;
use App\Http\Controllers\Controller;
use App\Http\Resources\AllocationResource;
use App\Http\Resources\ListingResource;
use App\Http\Resources\ReportResource;
use App\Models\Allocation;
use App\Models\Announcement;
use App\Models\FoodListing;
use App\Models\FraudReport;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Notifications\AnnouncementPublished;
use App\Notifications\ReportUpdated;
use App\Services\AllocationService;
use App\Services\ImpactService;
use App\Services\ListingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

/** Operational admin tasks that make sense on a phone. Setup work stays on the web panel. */
class AdminController extends Controller
{
    public function overview(ImpactService $impact): JsonResponse
    {
        $completed = $impact->allCompletedWithListings();

        return response()->json(['data' => [
            'stats' => $impact->platform(),
            'series' => $impact->monthlySeries($completed, 6),
            'categories' => $impact->categoryBreakdown($completed),
            'pending_verifications' => VerificationRequest::where('status', 'pending')->count(),
            'top_donors' => collect($impact->topDonors())->map(fn ($d) => ['name' => $d['user']->displayName(), 'meals' => $d['meals'], 'donations' => $d['donations']]),
        ]]);
    }

    public function listings(Request $request): AnonymousResourceCollection
    {
        $request->validate(['status' => ['nullable', Rule::enum(ListingStatus::class)], 'q' => ['nullable', 'string', 'max:100']]);

        return ListingResource::collection(FoodListing::with('donor.organization', 'category', 'images')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $t) => $q->where('title', 'like', "%{$t}%"))
            ->latest()->paginate(20));
    }

    public function cancelListing(Request $request, FoodListing $listing, ListingService $listings): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $listings->cancel($listing, $request->user(), 'Removed by admin: '.$data['reason']);

        return response()->json(['message' => 'Listing removed.']);
    }

    public function deliveries(Request $request): AnonymousResourceCollection
    {
        $scope = $request->validate(['scope' => ['nullable', 'in:open,completed,failed']])['scope'] ?? 'open';

        return AllocationResource::collection(Allocation::with(AllocationController::WITH)
            ->when($scope === 'open', fn ($q) => $q->open())
            ->when($scope === 'failed', fn ($q) => $q->whereIn('status', ['failed', 'cancelled']))
            ->when($scope === 'completed', fn ($q) => $q->completed())
            ->latest()->paginate(20));
    }

    public function cancelDelivery(Request $request, Allocation $allocation, AllocationService $service): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $service->release($allocation, AllocationStatus::Cancelled, 'Cancelled by admin: '.$data['reason'], $request->user());

        return response()->json(['message' => 'Allocation cancelled.']);
    }

    public function reports(Request $request): AnonymousResourceCollection
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(['active', 'all', ...ReportStatus::values()])]])['status'] ?? 'active';

        return ReportResource::collection(FraudReport::with('reporter.organization', 'reportedUser.organization', 'listing')
            ->when($status === 'active', fn ($q) => $q->whereIn('status', ['open', 'investigating']))
            ->when(! in_array($status, ['active', 'all'], true), fn ($q) => $q->where('status', $status))
            ->latest()->paginate(20));
    }

    public function updateReport(Request $request, FraudReport $report): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ReportStatus::class)],
            'resolution_notes' => ['nullable', 'required_if:status,resolved,dismissed', 'string', 'max:2000'],
        ]);
        $report->status = ReportStatus::from($data['status']);
        $report->resolution_notes = $data['resolution_notes'] ?? $report->resolution_notes;
        $report->handled_by = $request->user()->id;
        $report->resolved_at = in_array($report->status, [ReportStatus::Resolved, ReportStatus::Dismissed], true) ? now() : null;
        $report->save();
        $report->reporter->notify(new ReportUpdated($report));

        return response()->json(['message' => 'Report updated.', 'data' => new ReportResource($report)]);
    }

    public function announcements(): JsonResponse
    {
        $page = Announcement::latest()->paginate(15);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Announcement $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'body' => $a->body,
                'audience' => Announcement::AUDIENCES[$a->audience] ?? $a->audience,
                'recipients' => $a->recipients_count,
                'sent_at' => $a->sent_at?->toIso8601String(),
            ])->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage()],
        ]);
    }

    public function announce(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:3000'],
            'audience' => ['required', Rule::in(array_keys(Announcement::AUDIENCES))],
        ]);
        $announcement = Announcement::create($data + ['author_id' => $request->user()->id]);
        $recipients = User::query()->where('status', UserStatus::Active->value)->where('role', '!=', UserRole::Admin->value)
            ->when($data['audience'] !== 'all', fn ($q) => $q->where('role', $data['audience']))->get();
        Notification::send($recipients, new AnnouncementPublished($announcement));
        $announcement->forceFill(['recipients_count' => $recipients->count(), 'sent_at' => now()])->save();

        return response()->json(['message' => "Announcement sent to {$recipients->count()} users."], 201);
    }
}
