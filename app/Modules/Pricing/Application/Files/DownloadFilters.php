<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;

final readonly class DownloadFilters
{
    /** @param  'no_price'|'hand'|null  $only */
    public function __construct(
        public ?string $storeId,
        public ?string $cityId,
        public PackSizeSearch $packSizes,
        public ?string $only,
    ) {}
}
