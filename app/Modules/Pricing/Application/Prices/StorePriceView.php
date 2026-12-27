<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Domain\PriceDecision;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** A pack size in one store, as staff see it. */
final readonly class StorePriceView
{
    /**
     * @param  StorePrice|null  $row  null = no price and no buying cost yet
     * @param  PriceDecision|null  $byRule  what the brand or the rules give; null = no rule fits
     */
    public function __construct(
        public DarkStoreSummary $store,
        public PackSize $packSize,
        public ?StorePrice $row,
        public ?PriceDecision $byRule,
    ) {}
}
