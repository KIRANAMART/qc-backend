<?php

declare(strict_types=1);

namespace App\Support\OpeningHours;

/** One weekday in the opening hours form (STR-W3). */
enum DayMode: string
{
    case Hours = 'hours';
    case AllDay = 'all_day';
    case Closed = 'closed';
}
