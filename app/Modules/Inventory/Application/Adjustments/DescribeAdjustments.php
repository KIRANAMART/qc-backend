<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use App\Modules\Inventory\Application\Stock\DescribeStock;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Domain\Models\StockItem;

final class DescribeAdjustments
{
    public function __construct(private readonly DescribeStock $stock) {}

    /**
     * @param  list<StockAdjustment>  $adjustments
     * @return list<AdjustmentView>
     */
    public function many(array $adjustments): array
    {
        $items = StockItem::query()->whereKey(array_map(fn (StockAdjustment $adjustment): string => $adjustment->stock_item_id, $adjustments))->get()->all();
        $views = [];
        foreach ($this->stock->many(array_values($items)) as $view) {
            $views[$view->item->id] = $view;
        }

        return array_map(fn (StockAdjustment $adjustment): AdjustmentView => new AdjustmentView($adjustment, $views[$adjustment->stock_item_id]), $adjustments);
    }
}
