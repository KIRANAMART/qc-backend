<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Inventory\Application\Stock\StockItemView;
use App\Modules\Inventory\Domain\Models\StockBatch;

final readonly class BatchView
{
    public function __construct(
        public StockBatch $batch,
        public StockItemView $stock,
    ) {}
}
