<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use App\Modules\Identity\Domain\Enums\OtpPurpose;
use App\Modules\Identity\Domain\Models\CustomerOtp;
use Illuminate\Support\Facades\DB;

/**
 * Checks a code for a number (used by OTP sign-in and by adding a mobile to an account).
 * A code works once. 5 wrong codes lock the number for 15 minutes and drop the code.
 * Runs in its own transaction so wrong tries are counted even though an error is thrown.
 */
final class CheckCustomerOtp
{
    public function __invoke(string $phone, string $code, OtpPurpose $purpose = OtpPurpose::CustomerLogin): void
    {
        $error = DB::transaction(function () use ($phone, $code, $purpose): ?CustomerAuthException {
            $otp = CustomerOtp::query()->where('phone', $phone)->lockForUpdate()->first();

            if ($otp !== null && $otp->isLocked()) {
                return CustomerAuthException::otpLocked(max(1, (int) ceil(now()->diffInSeconds($otp->locked_until, true))));
            }

            if ($otp === null || $otp->code_hash === null || $otp->expires_at === null || $otp->expires_at->isPast()) {
                return CustomerAuthException::otpExpired();
            }

            if (! hash_equals($otp->code_hash, CustomerOtp::hashCode($phone, $code, $purpose))) {
                $attempts = $otp->failed_attempts + 1;
                $max = (int) config('identity.customer.otp_max_attempts');

                if ($attempts >= $max) {
                    $minutes = (int) config('identity.customer.otp_lockout_minutes');
                    $otp->forceFill(['failed_attempts' => 0, 'code_hash' => null, 'expires_at' => null, 'locked_until' => now()->addMinutes($minutes)])->save();

                    return CustomerAuthException::otpLocked($minutes * 60);
                }

                $otp->forceFill(['failed_attempts' => $attempts])->save();

                return CustomerAuthException::otpInvalid($max - $attempts);
            }

            // Used: the next sign-in needs a new code; the resend window starts fresh.
            $otp->forceFill(['code_hash' => null, 'expires_at' => null, 'failed_attempts' => 0, 'send_count' => 0, 'window_started_at' => null])->save();

            return null;
        });

        if ($error !== null) {
            throw $error;
        }
    }
}
