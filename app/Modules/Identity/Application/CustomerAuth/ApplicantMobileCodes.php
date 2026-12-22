<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use App\Modules\Identity\Contracts\ConfirmsApplicantMobile;
use App\Modules\Identity\Contracts\MobileCodeSent;
use App\Modules\Identity\Domain\Enums\OtpPurpose;

/** The customer OTP for vendor registration. Makes no customer account. */
final class ApplicantMobileCodes implements ConfirmsApplicantMobile
{
    public function __construct(
        private readonly RequestCustomerOtp $request,
        private readonly CheckCustomerOtp $check,
    ) {}

    public function sendCode(string $phone): MobileCodeSent
    {
        $sent = ($this->request)($phone, OtpPurpose::VendorRegistration);

        return new MobileCodeSent($sent->phone, $sent->expiresAt, $sent->resendAvailableAt, $sent->resendsLeft);
    }

    public function confirm(string $phone, string $code): void
    {
        ($this->check)($phone, $code, OtpPurpose::VendorRegistration);
    }
}
