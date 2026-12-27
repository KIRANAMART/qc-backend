<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorCatalog;

/** Search and filters of "Add products from the catalog". */
final readonly class CatalogFilters
{
    public function __construct(
        public ?string $search = null,
        /** With everything below it. */
        public ?string $categoryId = null,
        public ?string $brandId = null,
        /** True = at least one size is in the vendor's products; false = none; null = all. */
        public ?bool $added = null,
        public int $perPage = 20,
    ) {}
}
