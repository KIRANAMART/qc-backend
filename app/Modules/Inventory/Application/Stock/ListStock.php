<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Enums\StockStatus;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\ReorderLevel;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /admin/v1/inventory/stock: what one store keeps, also products that are hidden in the catalog. */
final class ListStock
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly DescribeStock $describe,
    ) {}

    public function __invoke(StockFilters $filters): StockPage
    {
        $store = $this->stores->one($filters->storeId);
        // A store has a few thousand rows at most; the names and their order are in the catalog.
        $items = StockItem::ours()->where('store_id', $store->id)->where('kept', true)->get()->keyBy('pack_size_id');
        $counts = ['all' => 0, 'low' => 0, 'out' => 0, 'no_level' => 0];
        $shown = [];
        foreach ($this->packSizes->search($filters->packSizes) as $packSizeId) {
            $item = $items->get($packSizeId);
            if ($item === null) {
                continue;
            }
            $status = ReorderLevel::status($item->available(), $item->reorder_level);
            $is = ['low' => $status === StockStatus::Low, 'out' => $status === StockStatus::Out, 'no_level' => $item->reorder_level === null];
            $counts['all']++;
            foreach ($is as $name => $yes) {
                $counts[$name] += $yes ? 1 : 0;
            }
            if ($filters->status === null || $is[$filters->status->value]) {
                $shown[] = $item;
            }
        }
        // The sort is stable, so equal ones stay A to Z.
        match ($filters->sort) {
            'available' => usort($shown, fn (StockItem $a, StockItem $b): int => $a->available() <=> $b->available()),
            'changed' => usort($shown, fn (StockItem $a, StockItem $b): int => $b->stock_changed_at <=> $a->stock_changed_at),
            default => null,
        };
        $onPage = array_slice($shown, ($filters->page - 1) * $filters->perPage, $filters->perPage);

        return new StockPage(new LengthAwarePaginator($this->describe->many($onPage), count($shown), $filters->perPage, $filters->page), $counts);
    }
}
