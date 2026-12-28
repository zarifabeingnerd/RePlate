<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\TaskStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\DomainRuleException;
use App\Models\DeliveryTask;
use App\Models\FoodListing;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Notifications\AccountStatusChanged;
use Illuminate\Support\Facades\DB;

/**
 * Admin account lifecycle: approve / reject verification, suspend,
 * reinstate.
 */
class AccountService
{
    public function __construct(
        private ListingService $listings,
        private DeliveryService $delivery,
    ) {}

    public function approve(User $user, User $admin, ?int $priorityLevel = null, ?string $notes = null): void
    {
        $this->guardNotAdmin($user);
        if (! in_array($user->status, [UserStatus::Pending, UserStatus::Rejected], true)) {
            throw new DomainRuleException('Only pending or rejected accounts can be approved. Use reinstate for suspended accounts.');
        }

        DB::transaction(function () use ($user, $admin, $priorityLevel, $notes) {
            $user->status = UserStatus::Active;
            $user->status_reason = null;
            $user->approved_at = now();
            $user->save();

            $user->organization?->forceFill(['verified_at' => now()])->save();
            if ($priorityLevel && $user->recipientProfile) {
                $user->recipientProfile->forceFill(['priority_level' => $priorityLevel])->save();
            }
            $this->reviewPending($user, $admin, VerificationStatus::Approved, $notes);
        });

        $user->notify(new AccountStatusChanged($user));
    }

    public function reject(User $user, User $admin, string $reason): void
    {
        $this->guardNotAdmin($user);
        if ($user->status !== UserStatus::Pending) {
            throw new DomainRuleException('Only pending accounts can be rejected.');
        }

        DB::transaction(function () use ($user, $admin, $reason) {
            $user->status = UserStatus::Rejected;
            $user->status_reason = $reason;
            $user->save();
            $this->reviewPending($user, $admin, VerificationStatus::Rejected, $reason);
        });

        $user->notify(new AccountStatusChanged($user));
    }

    /** Suspending also withdraws the user's live listings and open tasks. */
    public function suspend(User $user, User $admin, string $reason): void
    {
        $this->guardNotAdmin($user);

        $user->status = UserStatus::Suspended;
        $user->status_reason = $reason;
        $user->save();

        FoodListing::where('donor_id', $user->id)
            ->whereIn('status', [ListingStatus::Available->value, ListingStatus::PartiallyAllocated->value])
            ->get()
            ->each(fn (FoodListing $l) => $this->listings->cancel($l, $admin, 'Donor account suspended'));

        DeliveryTask::where('rider_id', $user->id)->where('status', TaskStatus::Accepted->value)->get()
            ->each(fn (DeliveryTask $t) => $this->delivery->reject($t, $user, 'Rider account suspended'));

        $user->notify(new AccountStatusChanged($user));
    }

    public function reinstate(User $user): void
    {
        $this->guardNotAdmin($user);
        if ($user->status !== UserStatus::Suspended) {
            throw new DomainRuleException('Only suspended accounts can be reinstated.');
        }

        $user->status = UserStatus::Active;
        $user->status_reason = null;
        $user->save();
        $user->notify(new AccountStatusChanged($user));
    }

    private function guardNotAdmin(User $user): void
    {
        if ($user->isAdmin()) {
            throw new DomainRuleException('Administrator accounts cannot be changed here.');
        }
    }

    private function reviewPending(User $user, User $admin, VerificationStatus $status, ?string $notes): void
    {
        VerificationRequest::where('user_id', $user->id)
            ->where('status', VerificationStatus::Pending->value)
            ->update([
                'status' => $status->value,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);
    }
}
