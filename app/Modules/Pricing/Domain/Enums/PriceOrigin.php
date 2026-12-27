<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

/** Where the price of our own store comes from now. */
enum PriceOrigin: string
{
    /** Typed in, or from a file. It stays until somebody goes back to the rule. */
    case Hand = 'hand';

    /** Moves by itself with the MRP, the buying cost and the rule. */
    case Rule = 'rule';

    /** The brand is sold at MRP only (Catalog, Brands). */
    case Brand = 'brand';
}
