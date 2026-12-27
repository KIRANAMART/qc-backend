<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\ProductStatus;

/** Search, filters and sort of the products list. */
final readonly class ProductFilters
{
    public const SORTS = ['name', 'updated_at'];

    /** @param  string|null  $brandId  a brand, or NO_BRAND */
    public function __construct(
        public ?string $search = null,
        public ?string $categoryId = null,
        public ?string $brandId = null,
        public ?ProductStatus $status = null,
        public ?string $taxClassId = null,
        public ?string $attributeId = null,
        public ?string $attributeValueId = null,
        /** Products an import made or changed. */
        public ?string $importId = null,
        public string $sort = 'name',
        public bool $descending = false,
        public int $perPage = 20,
    ) {}

    public const NO_BRAND = 'none';
}
