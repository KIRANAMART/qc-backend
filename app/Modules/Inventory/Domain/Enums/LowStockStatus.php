<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum LowStockStatus: string
{
    case Out = 'out';
    case Low = 'low';

    /** Low or out, but what is on order brings it above the reorder level. */
    case EnoughOrdered = 'enough_ordered';
}
