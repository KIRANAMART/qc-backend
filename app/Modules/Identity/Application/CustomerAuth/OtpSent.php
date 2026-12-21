<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use Illuminate\Support\Carbon;

/** Answer to an OTP request: when the code expires and when the next one may be asked. */
final readonly class OtpSent
{
    public function __construct(
        public string $phone,
        public Carbon $expiresAt,
        public Carbon $resendAvailableAt,
        public int $resendsLeft,
    ) {}
}
