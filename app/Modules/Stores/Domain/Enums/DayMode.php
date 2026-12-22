<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Enums;

/** One weekday in the opening hours form (STR-W3). */
enum DayMode: string
{
    case Hours = 'hours';
    case AllDay = 'all_day';
    case Closed = 'closed';
}
