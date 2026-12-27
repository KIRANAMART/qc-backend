<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** What sellers may do with the selling price of a brand. Nobody may ever sell above MRP. */
enum PriceRule: string
{
    case UpToMrp = 'up_to_mrp';
    case MrpOnly = 'mrp_only';
    case MaxDiscount = 'max_discount';
}
