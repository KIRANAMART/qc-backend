<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use App\Modules\Identity\Domain\Enums\OtpPurpose;
use App\Modules\Identity\Domain\Models\CustomerOtp;
use App\Modules\Notifications\Contracts\SmsSender;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * POST /customer/v1/auth/otp/request: send a 6-digit code by SMS (5 minutes).
 * A new code needs 30 s since the last one, and at most 3 resends fit in 15 minutes.
 * A number locked after 5 wrong codes gets no new code until the lock ends.
 * Sends per hour (5 per number, 20 per IP) are limited by the route limiter auth.otp.
 */
final class RequestCustomerOtp
{
    public function __construct(private readonly SmsSender $sms) {}

    public function __invoke(string $phone, OtpPurpose $purpose = OtpPurpose::CustomerLogin): OtpSent
    {
        $config = config('identity.customer');
        $code = str_pad((string) random_int(0, 10 ** $config['otp_length'] - 1), $config['otp_length'], '0', STR_PAD_LEFT);

        $result = DB::transaction(function () use ($phone, $code, $config, $purpose): OtpSent|CustomerAuthException {
            CustomerOtp::query()->insertOrIgnore(['phone' => $phone, 'created_at' => now(), 'updated_at' => now()]);
            /** @var CustomerOtp $otp */
            $otp = CustomerOtp::query()->where('phone', $phone)->lockForUpdate()->firstOrFail();

            if ($otp->isLocked()) {
                return CustomerAuthException::otpLocked(self::secondsUntil($otp->locked_until));
            }

            $resendAt = $otp->last_sent_at?->copy()->addSeconds($config['otp_resend_seconds']);
            if ($resendAt !== null && $resendAt->isFuture()) {
                return CustomerAuthException::otpResendTooSoon(self::secondsUntil($resendAt));
            }

            $windowEnd = $otp->window_started_at?->copy()->addMinutes($config['otp_resend_window_minutes']);
            if ($windowEnd === null || $windowEnd->isPast()) {
                $otp->forceFill(['window_started_at' => now(), 'send_count' => 0]);
                $windowEnd = now()->addMinutes($config['otp_resend_window_minutes']);
            }

            // First send + otp_max_resends resends per window.
            if ($otp->send_count >= 1 + $config['otp_max_resends']) {
                return CustomerAuthException::otpResendLimit(self::secondsUntil($windowEnd));
            }

            $otp->forceFill([
                'code_hash' => CustomerOtp::hashCode($phone, $code, $purpose),
                'expires_at' => now()->addMinutes($config['otp_minutes']),
                'failed_attempts' => 0,
                'send_count' => $otp->send_count + 1,
                'last_sent_at' => now(),
            ])->save();

            return new OtpSent(
                phone: $phone,
                expiresAt: $otp->expires_at,
                resendAvailableAt: now()->addSeconds($config['otp_resend_seconds']),
                resendsLeft: max(0, 1 + $config['otp_max_resends'] - $otp->send_count),
            );
        });

        if ($result instanceof CustomerAuthException) {
            throw $result;
        }

        $this->sms->send($phone, $purpose->smsText($code, (int) $config['otp_minutes']));

        return $result;
    }

    private static function secondsUntil(?CarbonInterface $time): int
    {
        return $time === null ? 0 : max(1, (int) ceil(now()->diffInSeconds($time, true)));
    }
}
