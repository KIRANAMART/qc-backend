<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Pricing\Domain\Enums\PriceListStatus;

final readonly class StorePriceFilters
{
    /** @param  'name'|'changed'  $sort */
    public function __construct(
        public string $storeId,
        public PackSizeSearch $packSizes,
        public ?PriceListStatus $status = null,
        public ?string $ruleId = null,
        public string $sort = 'name',
        public int $page = 1,
        public int $perPage = 20,
    ) {}
}
