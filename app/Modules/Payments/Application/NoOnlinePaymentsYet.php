<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application;

use App\Modules\Payments\Contracts\ChecksOnlinePayments;

/** Stand-in until the payment gateway is live (KAN-87). */
final class NoOnlinePaymentsYet implements ChecksOnlinePayments
{
    public function areLive(?string $cityId = null): bool
    {
        return false;
    }
}
