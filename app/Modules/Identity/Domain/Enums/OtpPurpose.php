<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Enums;

/**
 * What a code sent by SMS is for. A code only works for its own purpose; the limits (resends, wrong
 * codes, lock) count per mobile number, whatever the purpose.
 */
enum OtpPurpose: string
{
    case CustomerLogin = 'customer_login';
    case VendorRegistration = 'vendor_registration';

    public function smsText(string $code, int $minutes): string
    {
        $what = match ($this) {
            self::CustomerLogin => 'your KiranaMart login code',
            self::VendorRegistration => 'your code to register your shop on KiranaMart',
        };

        return "{$code} is {$what}. It expires in {$minutes} minutes. Never share it with anyone.";
    }
}
