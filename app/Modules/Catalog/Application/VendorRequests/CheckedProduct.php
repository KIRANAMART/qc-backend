<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Application\VendorCatalog\CatalogProduct;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;

/** Do we have this product already? */
final readonly class CheckedProduct
{
    /**
     * @param  CatalogProduct|null  $product  on sale with exactly this barcode
     * @param  string|null  $outsideGroup  we have the barcode, but in this main category, which the vendor may not sell
     * @param  list<CatalogProduct>  $similar  with a name like it, best first
     * @param  VendorProductRequest|null  $waiting  the vendor asked for it already
     */
    public function __construct(
        public ?CatalogProduct $product,
        public ?string $outsideGroup,
        public array $similar,
        public ?VendorProductRequest $waiting,
    ) {}
}
