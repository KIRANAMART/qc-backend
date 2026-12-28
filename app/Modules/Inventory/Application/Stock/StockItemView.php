<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** A stock item with its names. */
final readonly class StockItemView
{
    /**
     * @param  PackSize|null  $packSize  null = removed from the catalog
     * @param  array{thumb: string, card: string, full: string}|null  $picture
     */
    public function __construct(
        public StockItem $item,
        public DarkStoreSummary $store,
        public ?PackSize $packSize,
        public ?array $picture,
    ) {}
}
