<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Allocation;
use App\Models\FoodListing;
use App\Models\User;
use App\Services\AccountService;
use App\Services\ImpactService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private AccountService $accounts) {}

    public function index(Request $request): View
    {
        $request->validate([
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
        ]);

        $users = User::with('organization')
            ->when($request->role, fn ($q, $r) => $q->where('role', $r))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")
                ->orWhereHas('organization', fn ($o) => $o->where('name', 'like', "%{$term}%"))))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user, ImpactService $impact): View
    {
        $user->load('organization', 'donorProfile', 'recipientProfile', 'riderProfile', 'verificationRequests.reviewer', 'badges');

        return view('admin.users.show', [
            'user' => $user,
            'rating' => $user->averageRating(),
            'impact' => match ($user->role) {
                UserRole::Donor => $impact->forDonor($user),
                UserRole::Recipient => $impact->forRecipient($user),
                UserRole::Rider => $impact->forRider($user),
                UserRole::Admin => null,
            },
            'tasks' => $user->deliveryTasks()->with('allocation.listing')->latest()->limit(10)->get(),
            'listings' => FoodListing::where('donor_id', $user->id)->latest()->limit(10)->get(),
            'allocations' => Allocation::where('recipient_id', $user->id)->with('listing')->latest()->limit(10)->get(),
        ]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'priority_level' => ['nullable', 'integer', 'between:1,5'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->accounts->approve($user, $request->user(), $data['priority_level'] ?? null, $data['notes'] ?? null);

        return redirect()->route('admin.users.outcome', $user)->with('success', "{$user->name} approved.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->accounts->reject($user, $request->user(), $data['reason']);

        return redirect()->route('admin.users.outcome', $user)->with('success', "{$user->name} rejected.");
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->accounts->suspend($user, $request->user(), $data['reason']);

        return redirect()->route('admin.users.outcome', $user)->with('success', "{$user->name} suspended.");
    }

    public function reinstate(User $user): RedirectResponse
    {
        $this->accounts->reinstate($user);

        return redirect()->route('admin.users.show', $user)->with('success', "{$user->name} reinstated.");
    }

    /** Change a user's role (creates the role profile if missing). */
    public function changeRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::enum(UserRole::class)]]);
        abort_if($user->id === $request->user()->id, 422, 'You cannot change your own role.');
        abort_if($user->isAdmin(), 422, 'Administrator roles cannot be changed from the panel.');

        $role = UserRole::from($data['role']);
        $user->role = $role;
        $user->save();

        match ($role) {
            UserRole::Donor => $user->donorProfile()->firstOrCreate([], ['donor_type' => $user->organization?->type->value ?? 'household', 'organization_id' => $user->organization?->id]),
            UserRole::Recipient => $user->recipientProfile()->firstOrCreate([], ['recipient_type' => 'individual']),
            UserRole::Rider => $user->riderProfile()->firstOrCreate([]),
            UserRole::Admin => null,
        };

        return back()->with('success', "Role changed to {$role->label()}.");
    }

    public function updatePriority(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isRecipient(), 422);
        $data = $request->validate(['priority_level' => ['required', 'integer', 'between:1,5']]);
        $user->recipientProfile->forceFill($data)->save();

        return back()->with('success', 'Recipient priority updated.');
    }
}
