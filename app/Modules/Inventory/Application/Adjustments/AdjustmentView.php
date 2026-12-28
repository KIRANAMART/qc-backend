<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use App\Modules\Inventory\Application\Stock\StockItemView;
use App\Modules\Inventory\Domain\Models\StockAdjustment;

final readonly class AdjustmentView
{
    public function __construct(
        public StockAdjustment $adjustment,
        public StockItemView $stock,
    ) {}
}
