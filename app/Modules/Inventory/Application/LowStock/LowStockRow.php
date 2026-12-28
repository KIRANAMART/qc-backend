<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\LowStock;

use App\Modules\Inventory\Application\Stock\StockItemView;
use App\Modules\Inventory\Domain\Enums\LowStockStatus;

final readonly class LowStockRow
{
    /** @param  int|null  $suggestedOrder  null = no reorder level, so nobody said how much is enough */
    public function __construct(
        public StockItemView $stock,
        public LowStockStatus $status,
        public int $onOrder,
        public ?int $suggestedOrder,
    ) {}
}
