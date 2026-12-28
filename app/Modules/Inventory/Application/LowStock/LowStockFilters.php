<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\LowStock;

use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Inventory\Domain\Enums\LowStockStatus;

final readonly class LowStockFilters
{
    /** @param  PackSizeSearch  $packSizes  active ones only */
    public function __construct(
        public PackSizeSearch $packSizes,
        public ?string $storeId = null,
        public ?string $cityId = null,
        public ?LowStockStatus $status = null,
        public int $page = 1,
        public int $perPage = 20,
    ) {}
}
