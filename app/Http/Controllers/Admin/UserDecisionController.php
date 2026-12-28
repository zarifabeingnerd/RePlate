<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ListingStatus;
use App\Enums\TaskStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\FraudReport;
use App\Models\User;
use App\Notifications\AccountStatusChanged;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pages around the account decisions (review, approve, reject, suspend and
 * their outcome). The decisions themselves are made in UserController.
 */
class UserDecisionController extends Controller
{
    public function review(User $user): View|RedirectResponse
    {
        if ($user->isAdmin()) {
            return redirect()->route('admin.users.show', $user);
        }
        $user->load('organization', 'donorProfile', 'recipientProfile', 'riderProfile', 'verificationRequests.reviewer');

        return view('admin.verifications.review', compact('user'));
    }

    public function approve(Request $request, User $user): View|RedirectResponse
    {
        return $this->form($request, $user, 'admin.verifications.approve', UserStatus::Pending, UserStatus::Rejected);
    }

    public function reject(Request $request, User $user): View|RedirectResponse
    {
        return $this->form($request, $user, 'admin.verifications.reject', UserStatus::Pending);
    }

    public function requestInfo(Request $request, User $user): View|RedirectResponse
    {
        return $this->form($request, $user, 'admin.verifications.request-info', UserStatus::Pending);
    }

    public function suspend(Request $request, User $user): View|RedirectResponse
    {
        return $this->form($request, $user, 'admin.users.suspend', UserStatus::Active)
            ->with('activity', [
                'Live listings to withdraw' => $user->listings()->whereIn('status', [ListingStatus::Available->value, ListingStatus::PartiallyAllocated->value])->count(),
                'Accepted deliveries to release' => $user->deliveryTasks()->where('status', TaskStatus::Accepted->value)->count(),
                'Reports about this user' => FraudReport::where('reported_user_id', $user->id)->count(),
                'Open reports' => FraudReport::where('reported_user_id', $user->id)->whereIn('status', ['open', 'investigating'])->count(),
            ]);
    }

    /** What was decided, read back from the stored account. */
    public function outcome(Request $request, User $user): View|RedirectResponse
    {
        if ($user->isAdmin() || $user->status === UserStatus::Pending) {
            return redirect()->route('admin.users.show', $user);
        }

        // The page itself is the confirmation, so the short message would repeat it.
        $request->session()->forget('success');

        return view('admin.users.outcome', [
            'user' => $user->load('organization', 'recipientProfile'),
            'review' => $user->verificationRequests()->with('reviewer')->whereNotNull('reviewed_at')->latest('reviewed_at')->first(),
            'notice' => $user->notifications()->where('type', AccountStatusChanged::class)->latest()->first(),
        ]);
    }

    private function form(Request $request, User $user, string $view, UserStatus ...$allowed): View|RedirectResponse
    {
        if ($user->isAdmin() || ! in_array($user->status, $allowed, true)) {
            $request->session()->reflash();

            return redirect()->route('admin.users.show', $user);
        }

        return view($view, ['user' => $user->load('organization', 'recipientProfile', 'verificationRequests')]);
    }
}
