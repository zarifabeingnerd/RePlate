<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function __construct(private AccountService $accounts) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return UserResource::collection(User::with('organization', 'recipientProfile', 'riderProfile')
            ->when($request->role, fn ($q, $r) => $q->where('role', $r))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")
                ->orWhereHas('organization', fn ($o) => $o->where('name', 'like', "%{$term}%"))))
            ->latest()->paginate(20));
    }

    public function show(Request $request, User $user): JsonResponse
    {
        return response()->json(['data' => (new UserResource($user))->toArray($request) + [
            'documents' => $user->verificationRequests()->latest()->get()->map(fn (VerificationRequest $v) => [
                'id' => $v->id,
                'type' => VerificationRequest::DOCUMENT_TYPES[$v->document_type] ?? $v->document_type,
                'number' => $v->document_number,
                'status' => $v->status->value,
                'status_label' => $v->status->label(),
                'is_pdf' => str_ends_with(strtolower($v->document_path), '.pdf'),
                'created_at' => $v->created_at->toIso8601String(),
            ]),
        ]]);
    }

    /** Private disk; admins only (route middleware). */
    public function document(VerificationRequest $verification): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($verification->document_path), 404);

        return Storage::disk('local')->response($verification->document_path);
    }

    public function approve(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'priority_level' => ['nullable', 'integer', 'between:1,5'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->accounts->approve($user, $request->user(), $data['priority_level'] ?? null, $data['notes'] ?? null);

        return response()->json(['message' => "{$user->displayName()} approved."]);
    }

    public function reject(Request $request, User $user): JsonResponse
    {
        $this->accounts->reject($user, $request->user(), $this->reason($request));

        return response()->json(['message' => "{$user->displayName()} rejected."]);
    }

    public function suspend(Request $request, User $user): JsonResponse
    {
        $this->accounts->suspend($user, $request->user(), $this->reason($request));

        return response()->json(['message' => "{$user->displayName()} suspended."]);
    }

    public function reinstate(User $user): JsonResponse
    {
        $this->accounts->reinstate($user);

        return response()->json(['message' => "{$user->displayName()} reinstated."]);
    }

    private function reason(Request $request): string
    {
        return $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];
    }
}
