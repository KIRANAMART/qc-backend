<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

enum CouponType: string
{
    /** A fixed amount, like ₹50 off. */
    case Flat = 'flat';
    /** Like 20% off, up to ₹100. */
    case Percent = 'percent';
}
