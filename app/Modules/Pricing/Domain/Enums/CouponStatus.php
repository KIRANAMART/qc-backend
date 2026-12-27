<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

/** Never stored: it follows from the dates, the counter and the switch, so no job has to start or end a coupon. */
enum CouponStatus: string
{
    case Live = 'live';
    case StartsLater = 'starts_later';
    /** Every use is taken. Live again when an order is cancelled or the limit goes up. */
    case UsedUp = 'used_up';
    case Ended = 'ended';
    /** By hand. Wins over all others. */
    case SwitchedOff = 'switched_off';
}
