<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Quotes;

/** Which days the lowest price is from. */
enum PriorPriceKind: string
{
    /** Today's price has counted for 30 days or longer, so it is the lowest itself. */
    case Last30Days = 'last_30_days';
    /** The 30 days before today's price started. */
    case Before = 'before_this_price';
    /** On sale there for less than 30 days before today's price started: the days there are. */
    case SinceFirstPrice = 'since_first_price';
}
