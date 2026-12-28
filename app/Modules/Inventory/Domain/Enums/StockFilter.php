<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

/** Tabs and shortcuts of the stock list. */
enum StockFilter: string
{
    case Low = 'low';
    case Out = 'out';

    /** Without a reorder level. */
    case NoLevel = 'no_level';
}
