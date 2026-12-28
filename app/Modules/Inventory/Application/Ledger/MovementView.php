<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Ledger;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

final readonly class MovementView
{
    /** The column of the sort order: Laravel reads the cursor of the next page from it. */
    public int $seq;

    /** @param  PackSize|null  $packSize  null = removed from the catalog */
    public function __construct(
        public StockMovement $movement,
        public DarkStoreSummary $store,
        public ?PackSize $packSize,
    ) {
        $this->seq = $movement->seq;
    }
}
