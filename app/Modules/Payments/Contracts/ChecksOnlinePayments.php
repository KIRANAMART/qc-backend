<?php

declare(strict_types=1);

namespace App\Modules\Payments\Contracts;

/**
 * Can customers pay online (KAN-442)? Pricing asks before staff switch off cash on delivery: with both off nobody could
 * order. KAN-87 binds the real answer; until then it is no (NoOnlinePaymentsYet).
 */
interface ChecksOnlinePayments
{
    /** @param  string|null  $cityId  null = in every city */
    public function areLive(?string $cityId = null): bool;
}
