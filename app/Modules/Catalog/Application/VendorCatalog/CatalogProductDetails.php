<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorCatalog;

use App\Modules\Catalog\Application\Products\ProductView;

/** One product with its label, so the vendor can compare it with the pack in hand. */
final readonly class CatalogProductDetails
{
    public function __construct(
        public CatalogProduct $listed,
        public ProductView $view,
    ) {}
}
