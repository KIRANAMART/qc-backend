<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Inventory\Domain\Enums\StockFilter;

final readonly class StockFilters
{
    /** @param  'name'|'available'|'changed'  $sort */
    public function __construct(
        public string $storeId,
        public PackSizeSearch $packSizes,
        public ?StockFilter $status = null,
        public string $sort = 'name',
        public int $page = 1,
        public int $perPage = 20,
    ) {}
}
