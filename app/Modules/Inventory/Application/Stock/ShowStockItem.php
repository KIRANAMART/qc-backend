<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Inventory\Domain\Models\StockItem;

/** GET /admin/v1/inventory/stock/{stock_item} */
final class ShowStockItem
{
    public function __construct(
        private readonly DescribeStock $describe,
        private readonly FindPieceValues $values,
    ) {}

    public function __invoke(StockItem $item): StockItemDetail
    {
        $view = $this->describe->one($item);

        return new StockItemDetail($view, $view->packSize === null ? null
            : ($this->values)($item->store_id, [$item->pack_size_id => $view->packSize])[$item->pack_size_id] ?? null);
    }
}
