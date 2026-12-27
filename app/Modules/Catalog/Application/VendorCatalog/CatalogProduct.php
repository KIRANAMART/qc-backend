<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorCatalog;

use App\Modules\Catalog\Application\Media\ImageSummary;
use App\Modules\Catalog\Domain\Models\Product;

/** A product of the catalog as a vendor sees it. Never prices or names of other sellers. */
final readonly class CatalogProduct
{
    /**
     * @param  list<string>  $path  category names from the main category down
     * @param  list<CatalogPackSize>  $packSizes  the ones on sale
     * @param  'none'|'some'|'all'  $added  all = every size at every location of the vendor
     */
    public function __construct(
        public Product $product,
        public array $path,
        public ?ImageSummary $image,
        public array $packSizes,
        public string $added,
    ) {}
}
