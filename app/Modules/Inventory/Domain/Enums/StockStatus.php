<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum StockStatus: string
{
    case InStock = 'in_stock';
    case Low = 'low';
    case Out = 'out';
}
