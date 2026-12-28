<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AllocationResource;
use App\Models\Allocation;
use App\Models\Message;
use App\Models\Rating;
use App\Services\HandoverService;
use App\Services\MessagingService;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** One handover: status, map points, codes, chat and ratings. Shared by all roles. */
class AllocationController extends Controller
{
    public const WITH = ['listing.donor.organization', 'listing.category', 'listing.images', 'recipient.organization', 'deliveryTask.rider.organization'];

    public function show(Request $request, Allocation $allocation, OtpService $otp): JsonResponse
    {
        $this->authorize('view', $allocation);
        $user = $request->user();
        $allocation->load(self::WITH);

        $held = $otp->heldBy($allocation, $user);
        $code = $held?->isUsable() ? $held : null;
        $rated = Rating::where('allocation_id', $allocation->id)->where('rater_id', $user->id)->pluck('ratee_id')->all();
        $others = collect([$allocation->listing->donor, $allocation->recipient, $allocation->deliveryTask?->rider])
            ->filter()->reject(fn ($u) => $u->id === $user->id)->values();

        return response()->json(['data' => (new AllocationResource($allocation))->toArray($request) + [
            'code' => $code ? [
                'purpose' => $code->purpose->value,
                'code' => $code->code,
                // What the QR encodes: a phone camera opens it on the web, the app reads the token.
                'qr' => route('handover.scan', $code->qr_token),
                'expires_at' => $code->expires_at->toIso8601String(),
            ] : null,
            'can_confirm_pickup' => $user->can('confirmSelfPickup', $allocation),
            'can_message' => $user->can('message', $allocation),
            'events' => $allocation->listing->events()
                ->where(fn ($q) => $q->where('allocation_id', $allocation->id)->orWhereNull('allocation_id'))
                ->with('actor.organization')->get()
                ->map(fn ($e) => ['label' => $e->label(), 'actor' => $e->actor?->displayName(), 'at' => $e->created_at->toIso8601String()]),
            'people' => $allocation->isParticipant($user) ? $others->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->displayName(),
                'role_label' => $u->role->label(),
                'can_rate' => $user->can('rate', $allocation) && ! in_array($u->id, $rated, true),
                'rated' => in_array($u->id, $rated, true),
            ]) : [],
        ]]);
    }

    public function messages(Request $request, Allocation $allocation): JsonResponse
    {
        $this->authorize('view', $allocation);

        return response()->json(['data' => $allocation->messages()->with('sender.organization')
            ->where('id', '>', (int) $request->query('after', 0))->get()
            ->map(fn (Message $m) => $this->present($m, $request->user()->id))]);
    }

    public function storeMessage(Request $request, Allocation $allocation, MessagingService $messaging): JsonResponse
    {
        $this->authorize('message', $allocation);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $message = $messaging->send($allocation, $request->user(), $data['body']);

        return response()->json(['data' => $this->present($message, $request->user()->id)], 201);
    }

    public function rate(Request $request, Allocation $allocation): JsonResponse
    {
        $this->authorize('rate', $allocation);
        $data = $request->validate([
            'ratee_id' => ['required', 'integer'],
            'score' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);
        $key = ['allocation_id' => $allocation->id, 'rater_id' => $request->user()->id, 'ratee_id' => (int) $data['ratee_id']];

        abort_unless(in_array($key['ratee_id'], $allocation->participantIds(), true) && $key['ratee_id'] !== $key['rater_id'], 422, 'This person did not take part in the donation.');
        abort_if(Rating::where($key)->exists(), 422, 'You have already rated this person for this donation.');
        Rating::create($key + ['score' => $data['score'], 'comment' => $data['comment'] ?? null]);

        return response()->json(['message' => 'Thanks for your rating!'], 201);
    }

    /** Donor types the recipient's pickup code. */
    public function confirmPickup(Request $request, Allocation $allocation, HandoverService $handover): JsonResponse
    {
        $this->authorize('confirmSelfPickup', $allocation);
        $data = $request->validate(['code' => ['required', 'digits:'.config('replate.otp.length')]]);
        $handover->confirmSelfPickup($allocation, $request->user(), $data['code']);

        return response()->json(['message' => 'Pickup confirmed.', 'allocation_id' => $allocation->id]);
    }

    /** What a scanned QR code refers to, before confirming. */
    public function scan(Request $request, string $token, OtpService $otp): JsonResponse
    {
        $code = $otp->findByToken($token);
        abort_unless((bool) $code, 404, 'This QR code is not valid.');
        abort_unless($otp->canVerify($code, $request->user()), 403, 'You are not the party who should verify this handover.');
        $code->load('allocation.listing', 'holder.organization');

        return response()->json(['data' => [
            'allocation_id' => $code->allocation_id,
            'purpose' => $code->purpose->value,
            'title' => $code->allocation->listing->title,
            'quantity' => $code->allocation->quantity,
            'unit' => $code->allocation->listing->unit->value,
            'holder' => $code->holder->displayName(),
            'usable' => $code->isUsable(),
        ]]);
    }

    public function confirmScan(Request $request, string $token, HandoverService $handover): JsonResponse
    {
        $allocation = $handover->confirmByToken($token, $request->user());

        return response()->json(['message' => 'Handover confirmed.', 'allocation_id' => $allocation->id]);
    }

    private function present(Message $m, int $viewerId): array
    {
        return [
            'id' => $m->id,
            'sender' => $m->sender->displayName(),
            'role' => $m->sender->role->label(),
            'mine' => $m->sender_id === $viewerId,
            'body' => $m->body,
            'created_at' => $m->created_at->toIso8601String(),
        ];
    }
}
