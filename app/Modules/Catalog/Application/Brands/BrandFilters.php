<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Domain\Enums\CatalogStatus;

/** Search, filters and sort of the brands list. */
final readonly class BrandFilters
{
    public const SORTS = ['name', 'products', 'updated_at'];

    public function __construct(
        public ?string $search = null,
        public ?CatalogStatus $status = null,
        public ?bool $registered = null,
        public string $sort = 'name',
        public bool $descending = false,
        public int $perPage = 20,
    ) {}
}
