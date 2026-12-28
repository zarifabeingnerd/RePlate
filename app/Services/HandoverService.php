<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Exceptions\DomainRuleException;
use App\Models\Allocation;
use App\Models\User;

/**
 * Entry point for confirming a handover, by typed code or scanned QR.
 * Routes to the right workflow step based on the code's purpose.
 */
class HandoverService
{
    public function __construct(
        private OtpService $otp,
        private DeliveryService $delivery,
        private CompletionService $completion,
        private DonationEventLogger $events,
    ) {}

    /** Donor confirms a recipient's self-pickup. */
    public function confirmSelfPickup(Allocation $allocation, User $donor, string $code): Allocation
    {
        if ($allocation->listing->donor_id !== $donor->id) {
            throw new DomainRuleException('Only the donor can confirm this pickup.');
        }
        if ($allocation->isDelivery()) {
            throw new DomainRuleException('This allocation is delivered by a rider.');
        }
        if (! $allocation->isOpen()) {
            throw new DomainRuleException('This allocation is already closed.');
        }

        $this->otp->verify($allocation, OtpPurpose::SelfPickup, $code, $donor);

        return $this->completion->complete($allocation, $donor);
    }

    /** Confirm using a scanned QR token: same checks as a typed code. */
    public function confirmByToken(string $token, User $verifier): Allocation
    {
        $otp = $this->otp->findByToken($token) ?? throw new DomainRuleException('This QR code is not valid.');
        $allocation = $otp->allocation()->with('listing', 'deliveryTask')->firstOrFail();
        $code = (string) $otp->code;

        match ($otp->purpose) {
            OtpPurpose::SelfPickup => $this->confirmSelfPickup($allocation, $verifier, $code),
            OtpPurpose::RiderPickup => $this->delivery->confirmPickup($this->task($allocation), $verifier, $code),
            OtpPurpose::RiderDelivery => $this->delivery->confirmDelivery($this->task($allocation), $verifier, $code),
        };

        return $allocation->fresh();
    }

    private function task(Allocation $allocation)
    {
        return $allocation->deliveryTask ?? throw new DomainRuleException('No delivery task exists for this allocation.');
    }
}
