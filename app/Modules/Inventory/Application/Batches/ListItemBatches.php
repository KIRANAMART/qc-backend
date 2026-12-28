<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockItem;

/** GET /admin/v1/inventory/stock/{stock_item}/batches: in the order they are packed. */
final class ListItemBatches
{
    public function __construct(private readonly DescribeBatches $describe) {}

    /** @return list<BatchView> */
    public function __invoke(StockItem $item): array
    {
        return $this->describe->many(array_values(StockBatch::firstOut(StockBatch::query()->where('stock_item_id', $item->id)->where('pieces', '>', 0))->get()->all()));
    }
}
