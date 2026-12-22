<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use Illuminate\Support\Carbon;

/** A code is on its way: when it expires and when the next one may be asked. */
final readonly class MobileCodeSent
{
    public function __construct(
        public string $phone,
        public Carbon $expiresAt,
        public Carbon $resendAvailableAt,
        public int $resendsLeft,
    ) {}
}
