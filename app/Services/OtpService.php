<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Exceptions\DomainRuleException;
use App\Models\Allocation;
use App\Models\OtpCode;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Handover codes (QR + 6-digit OTP) proving food changed hands.
 *
 * Who holds and who verifies each code:
 *  - self_pickup:    recipient holds  → donor verifies at handover
 *  - rider_pickup:   donor holds      → assigned rider verifies at pickup
 *  - rider_delivery: recipient holds  → assigned rider verifies at drop-off
 *
 * Codes are generated with a CSPRNG, stored encrypted, compared in constant
 * time, expire after the pickup deadline (+ grace) and lock after too many
 * wrong attempts.
 */
class OtpService
{
    public function issue(Allocation $allocation, OtpPurpose $purpose, User $holder): OtpCode
    {
        $length = config('replate.otp.length');
        $code = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);
        $base = $allocation->pickup_deadline ?? now()->addMinutes(config('replate.allocation.pickup_window_minutes'));
        $expires = $base->copy()->addMinutes(config('replate.otp.grace_minutes'));
        if ($purpose === OtpPurpose::RiderDelivery) {
            // Drop-off happens after pickup; give it a further window.
            $expires = $expires->addMinutes(config('replate.allocation.pickup_window_minutes'));
        }

        return OtpCode::updateOrCreate(
            ['allocation_id' => $allocation->id, 'purpose' => $purpose->value],
            [
                'holder_id' => $holder->id,
                'code' => $code,
                'qr_token' => Str::random(48),
                'attempts' => 0,
                'expires_at' => $expires,
                'used_at' => null,
                'verified_by' => null,
            ],
        );
    }

    /** The code a user holds for an allocation (to display), if any. */
    public function heldBy(Allocation $allocation, User $user): ?OtpCode
    {
        return $allocation->otpCodes()->where('holder_id', $user->id)->whereNull('used_at')->first();
    }

    /**
     * Verify a typed code. Throws DomainRuleException on any failure.
     * A wrong attempt is committed before the exception is thrown, so the
     * lockout counter cannot be rolled back.
     */
    public function verify(Allocation $allocation, OtpPurpose $purpose, string $code, User $verifier): OtpCode
    {
        [$otp, $error] = DB::transaction(function () use ($allocation, $purpose, $code, $verifier) {
            $otp = OtpCode::where('allocation_id', $allocation->id)
                ->where('purpose', $purpose->value)->lockForUpdate()->first()
                ?? throw new DomainRuleException('No handover code exists for this step.');

            $this->guard($otp, $verifier);

            if (! hash_equals((string) $otp->code, trim($code))) {
                $otp->increment('attempts');
                $left = config('replate.otp.max_attempts') - $otp->attempts;

                return [$otp, $left > 0
                    ? "Incorrect code. {$left} attempt(s) left."
                    : 'Too many incorrect attempts. The code is locked; contact support.'];
            }

            return [$this->markUsed($otp, $verifier), null];
        });

        if ($error) {
            throw new DomainRuleException($error);
        }

        return $otp;
    }

    public function findByToken(string $token): ?OtpCode
    {
        return OtpCode::where('qr_token', $token)->first();
    }

    /** Only the counterpart of the holder may verify. */
    public function canVerify(OtpCode $otp, User $user): bool
    {
        $allocation = $otp->allocation()->with('listing', 'deliveryTask')->first();

        return match ($otp->purpose) {
            OtpPurpose::SelfPickup => $allocation->listing->donor_id === $user->id,
            OtpPurpose::RiderPickup, OtpPurpose::RiderDelivery => $allocation->deliveryTask?->rider_id === $user->id,
        };
    }

    public function qrSvg(OtpCode $otp, int $size = 220): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));

        return $writer->writeString(route('handover.scan', $otp->qr_token));
    }

    private function guard(OtpCode $otp, User $verifier): void
    {
        if (! $this->canVerify($otp, $verifier)) {
            throw new DomainRuleException('You are not the party who should verify this handover.');
        }
        if ($otp->used_at) {
            throw new DomainRuleException('This handover has already been confirmed.');
        }
        if ($otp->expires_at->isPast()) {
            throw new DomainRuleException('This handover code has expired.');
        }
        if ($otp->attempts >= config('replate.otp.max_attempts')) {
            throw new DomainRuleException('Too many incorrect attempts. The code is locked; contact support.');
        }
    }

    private function markUsed(OtpCode $otp, User $verifier): OtpCode
    {
        $otp->used_at = now();
        $otp->verified_by = $verifier->id;
        $otp->save();

        return $otp;
    }
}
