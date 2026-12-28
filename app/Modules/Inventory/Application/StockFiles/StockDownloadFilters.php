<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

final readonly class StockDownloadFilters
{
    /** @param  'low'|'not_counted'|null  $only  low = also out of stock */
    public function __construct(
        public string $locationId,
        public ?string $categoryId,
        public ?string $only,
    ) {}
}
