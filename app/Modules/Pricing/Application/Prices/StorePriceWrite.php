<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Domain\PriceDecision;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** What a pack size gets in one store. */
final readonly class StorePriceWrite
{
    /** @param  StorePrice|null  $row  as it is saved now */
    public function __construct(
        public DarkStoreSummary $store,
        public PackSize $packSize,
        public ?StorePrice $row,
        public PriceDecision $decision,
        public ?int $costPaise,
    ) {}
}
