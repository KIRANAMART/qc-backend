<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/**
 * Proves that a business owner has the mobile number they register with (KAN-316). Same rules as customer
 * login: 6 digits, 5 minutes, 30 s between codes, 3 resends in 15 minutes, 5 wrong codes lock the number
 * for 15 minutes. Limit the route with throttle:auth.otp.
 */
interface ConfirmsApplicantMobile
{
    /**
     * Throws a ProblemException: 429 OTP_RESEND_TOO_SOON or OTP_RESEND_LIMIT, 423 OTP_LOCKED.
     *
     * @param  string  $phone  +91XXXXXXXXXX
     */
    public function sendCode(string $phone): MobileCodeSent;

    /**
     * Returns when the code is right; it works once.
     * Throws a ProblemException: 400 OTP_INVALID or OTP_EXPIRED, 423 OTP_LOCKED.
     */
    public function confirm(string $phone, string $code): void;
}
