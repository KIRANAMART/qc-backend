<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Inventory\Application\Stock\DescribeStock;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockItem;

final class DescribeBatches
{
    public function __construct(private readonly DescribeStock $stock) {}

    /**
     * @param  list<StockBatch>  $batches
     * @return list<BatchView>
     */
    public function many(array $batches): array
    {
        $items = StockItem::query()->whereKey(array_unique(array_map(fn (StockBatch $batch): string => $batch->stock_item_id, $batches)))->get()->all();
        $views = [];
        foreach ($this->stock->many(array_values($items)) as $view) {
            $views[$view->item->id] = $view;
        }

        return array_map(fn (StockBatch $batch): BatchView => new BatchView($batch, $views[$batch->stock_item_id]), $batches);
    }
}
