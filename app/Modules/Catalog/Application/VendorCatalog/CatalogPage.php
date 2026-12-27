<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorCatalog;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class CatalogPage
{
    /**
     * @param  LengthAwarePaginator<int, CatalogProduct>  $products
     * @param  list<string>  $outsideGroups  only when a search found nothing: main categories with such products that the vendor may not sell
     */
    public function __construct(
        public LengthAwarePaginator $products,
        public array $outsideGroups,
    ) {}
}
