<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

/** Tabs of the coupon list. Finished = used up, ended or switched off. */
enum CouponTab: string
{
    case Live = 'live';
    case StartsLater = 'starts_later';
    case Finished = 'finished';
    case All = 'all';
}
