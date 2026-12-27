<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

/** Tabs of the store price list. */
enum PriceListStatus: string
{
    case NoPrice = 'no_price';
    case Hand = 'hand';
    case BelowCost = 'below_cost';
}
