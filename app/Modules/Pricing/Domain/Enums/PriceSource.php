<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

/** Why a price changed, in the price history. */
enum PriceSource: string
{
    case Hand = 'hand';
    case Rule = 'rule';
    case File = 'file';

    /** The MRP in the catalog changed. */
    case Mrp = 'mrp';

    /** The vendor changed its own price. */
    case Vendor = 'vendor';
}
