<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

enum CouponUseStatus: string
{
    case Counted = 'counted';
    /** The order was cancelled: it counts neither for the customer nor for the total limit. */
    case GivenBack = 'given_back';
}
