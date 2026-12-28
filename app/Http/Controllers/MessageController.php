<?php

namespace App\Http\Controllers;

use App\Models\Allocation;
use App\Models\Message;
use App\Services\MessagingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function store(Request $request, Allocation $allocation, MessagingService $messaging): RedirectResponse|JsonResponse
    {
        $this->authorize('message', $allocation);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $message = $messaging->send($allocation, $request->user(), $data['body']);

        if ($request->expectsJson()) {
            return response()->json($this->present($message, $request->user()->id), 201);
        }

        return redirect()->to(route('allocations.show', $allocation).'#messages');
    }

    /** Messages after a given id (polling). */
    public function index(Request $request, Allocation $allocation): JsonResponse
    {
        $this->authorize('view', $allocation);
        $after = (int) $request->query('after', 0);

        return response()->json(
            $allocation->messages()->with('sender.organization')->where('id', '>', $after)->get()
                ->map(fn (Message $m) => $this->present($m, $request->user()->id))
        );
    }

    private function present(Message $m, int $viewerId): array
    {
        return [
            'id' => $m->id,
            'sender' => $m->sender->displayName(),
            'role' => $m->sender->role->label(),
            'mine' => $m->sender_id === $viewerId,
            'body' => e($m->body),
            'time' => $m->created_at->format('M j, g:i A'),
        ];
    }
}
