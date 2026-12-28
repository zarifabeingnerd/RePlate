<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Resources\UserResource;
use App\Models\RiderProfile;
use App\Models\VerificationRequest;
use App\Services\RewardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Verification, profile and notifications: JSON versions of the matching web pages. */
class AccountController extends Controller
{
    public function verification(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->verificationRequests()->latest()->get()
            ->map(fn (VerificationRequest $v) => [
                'id' => $v->id,
                'type' => VerificationRequest::DOCUMENT_TYPES[$v->document_type] ?? $v->document_type,
                'status' => $v->status->value,
                'status_label' => $v->status->label(),
                'created_at' => $v->created_at->toIso8601String(),
            ])]);
    }

    public function storeVerification(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);
        abort_if($user->verificationRequests()->where('status', 'pending')->exists(), 422, 'You already have a document under review.');

        $data = $request->validate([
            'document_type' => ['required', Rule::in(array_keys(VerificationRequest::DOCUMENT_TYPES))],
            'document_number' => ['nullable', 'string', 'max:64'],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.config('replate.uploads.max_document_kb')],
        ]);

        $user->verificationRequests()->create([
            'document_type' => $data['document_type'],
            'document_number' => $data['document_number'] ?? null,
            'document_path' => $request->file('document')->store('verifications/'.$user->id, 'local'),
        ]);

        if ($user->status->value === 'rejected') {
            $user->forceFill(['status' => 'pending', 'status_reason' => null])->save();
        }

        return response()->json(['message' => 'Document submitted. An administrator will review it shortly.'], 201);
    }

    public function updateProfile(ProfileUpdateRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->fill($request->validated());
        $user->notify_sms = $request->boolean('notify_sms');
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return response()->json(['message' => 'Profile updated.', 'data' => new UserResource($user)]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $user = $request->user();
        $rules = [];
        if ($user->organization) {
            $rules += [
                'organization_name' => ['required', 'string', 'max:255'],
                'registration_number' => ['nullable', 'string', 'max:64'],
                'description' => ['nullable', 'string', 'max:2000'],
            ];
        }
        if ($user->isRecipient()) {
            $rules += [
                'daily_capacity' => ['required', 'integer', 'min:1', 'max:5000'],
                'people_served' => ['required', 'integer', 'min:1', 'max:100000'],
                'can_self_pickup' => ['required', 'boolean'],
                'preferred_category_ids' => ['nullable', 'array'],
                'preferred_category_ids.*' => ['integer', 'exists:food_categories,id'],
            ];
        }
        if ($user->isRider()) {
            $rules += [
                'vehicle_type' => ['required', Rule::in(array_keys(RiderProfile::VEHICLES))],
                'service_radius_km' => ['required', 'integer', 'min:1', 'max:50'],
            ];
        }
        $data = collect($request->validate($rules));

        $user->organization?->update([
            'name' => $data['organization_name'],
            'registration_number' => $data->get('registration_number'),
            'description' => $data->get('description'),
        ]);
        if ($user->isRecipient()) {
            $user->recipientProfile->update([
                'daily_capacity' => $data['daily_capacity'],
                'people_served' => $data['people_served'],
                'can_self_pickup' => (bool) $data['can_self_pickup'],
                'preferred_category_ids' => array_map('intval', $data->get('preferred_category_ids') ?? []),
            ]);
        }
        if ($user->isRider()) {
            $user->riderProfile->update($data->only('vehicle_type', 'service_radius_km')->all());
        }

        return response()->json(['message' => 'Settings saved.', 'data' => new UserResource($user->fresh())]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'current_password:sanctum']]);
        abort_if($request->user()->isAdmin(), 403, 'Administrator accounts cannot be self-deleted.');
        $request->user()->delete();

        return response()->json(['message' => 'Account deleted.']);
    }

    /** Badge progress (donors and riders). */
    public function badges(Request $request, RewardService $rewards): JsonResponse
    {
        return response()->json(['data' => collect($rewards->progress($request->user()))->map(fn (array $p) => [
            'name' => $p['badge']->name,
            'description' => $p['badge']->description,
            'icon' => $p['badge']->icon,
            'threshold' => $p['badge']->threshold,
            'value' => $p['value'],
            'percent' => $p['percent'],
            'earned' => $p['earned_at'] !== null,
        ])]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $page = $request->user()->notifications()->paginate(20);

        return response()->json([
            'data' => $page->getCollection()->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? '',
                'body' => $n->data['body'] ?? '',
                'icon' => $n->data['icon'] ?? 'bell',
                'read' => $n->read_at !== null,
                'created_at' => $n->created_at->toIso8601String(),
                'target' => self::target($n->data['url'] ?? null),
            ])->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage()],
            'unread' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['unread' => $request->user()->unreadNotifications()->count()]);
    }

    public function readNotification(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->findOrFail($id)->markAsRead();

        return response()->json(['message' => 'Read.']);
    }

    public function readAllNotifications(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['message' => 'All notifications marked as read.']);
    }

    /** Stored links point at web pages; tell the app which screen that is. */
    public static function target(?string $url): ?array
    {
        $path = (string) parse_url((string) $url, PHP_URL_PATH);
        foreach ([
            'allocation' => '#/allocations/(\d+)$#',
            'donor_listing' => '#/donor/listings/(\d+)$#',
            'food' => '#/recipient/food/(\d+)$#',
            'task' => '#/rider/tasks/(\d+)$#',
        ] as $type => $pattern) {
            if (preg_match($pattern, $path, $m)) {
                return ['type' => $type, 'id' => (int) $m[1]];
            }
        }
        foreach (['claims' => '/recipient/claims', 'reports' => '/reports', 'profile' => '/profile', 'home' => '/dashboard'] as $type => $suffix) {
            if (str_ends_with($path, $suffix)) {
                return ['type' => $type, 'id' => null];
            }
        }

        return null;
    }
}
