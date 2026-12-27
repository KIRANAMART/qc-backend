<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

/** Why customers can't see a product. "Sold by nobody" comes with the listings (KAN-371). */
enum HiddenReason: string
{
    case Draft = 'draft';
    case Hidden = 'hidden';
    /** The category or one above it is hidden. */
    case Category = 'category';
    case Brand = 'brand';
}
