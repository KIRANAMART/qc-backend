<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

/** How a customer sees the stock of one seller. */
enum ShownState: string
{
    case InStock = 'in_stock';

    /** "Only 3 left" */
    case FewLeft = 'few_left';
    case SoldOut = 'sold_out';
}
