<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\Listings\ListingSearch;

final readonly class VendorStockFilters
{
    /** @param  'low'|'out'|'not_counted'|'no_level'|null  $status */
    public function __construct(
        public ListingSearch $search,
        public ?string $storeId,
        public ?string $status,
        public int $page,
        public int $perPage,
    ) {}
}
