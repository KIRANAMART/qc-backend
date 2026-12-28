<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\LowStock;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Application\Stock\DescribeStock;
use App\Modules\Inventory\Domain\Enums\LowStockStatus;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\ReorderLevel;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /admin/v1/inventory/low-stock: active products at or below their reorder level, or sold out. Sold out first, then the largest gap. */
final class ListLowStock
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly FindsPiecesOnOrder $onOrder,
        private readonly DescribeStock $describe,
    ) {}

    public function __invoke(LowStockFilters $filters): LowStockPage
    {
        $stores = array_keys(array_filter($this->stores->oneOrAll($filters->storeId), fn (DarkStoreSummary $store): bool => $filters->cityId === null || $store->cityId === $filters->cityId));
        // The names, and what is active, are in the catalog.
        $names = array_flip($this->packSizes->search($filters->packSizes));
        $kept = StockItem::ours()->whereIn('store_id', $stores)->where('kept', true);
        $withoutLevel = $kept->clone()->whereNull('reorder_level')->pluck('pack_size_id')->filter(fn (string $id): bool => isset($names[$id]))->count();
        $onOrder = $this->onOrder->of($stores);

        $counts = ['all' => 0, 'out' => 0, 'low' => 0, 'enough_ordered' => 0];
        $found = [];
        foreach ($kept->whereRaw('on_hand - reserved <= coalesce(reorder_level, 0)')->get() as $item) {
            if (! isset($names[$item->pack_size_id])) {
                continue;
            }
            $status = ReorderLevel::lowStatus($item->available(), $item->reorder_level, $onOrder[$item->store_id][$item->pack_size_id] ?? 0);
            $counts['all']++;
            $counts[$status->value]++;
            if ($filters->status === null || $filters->status === $status) {
                $found[] = [$item, $status];
            }
        }
        $order = fn (StockItem $item, LowStockStatus $status): array => [
            match ($status) {
                LowStockStatus::Out => 0,
                LowStockStatus::Low => 1,
                LowStockStatus::EnoughOrdered => 2,
            },
            $item->available() - ($item->reorder_level ?? 0), $names[$item->pack_size_id], $item->id,
        ];
        usort($found, fn (array $a, array $b): int => $order(...$a) <=> $order(...$b));

        $onPage = array_slice($found, ($filters->page - 1) * $filters->perPage, $filters->perPage);
        $views = $this->describe->many(array_column($onPage, 0));
        $rows = [];
        foreach ($onPage as $i => [$item, $status]) {
            $pieces = $onOrder[$item->store_id][$item->pack_size_id] ?? 0;
            $rows[] = new LowStockRow($views[$i], $status, $pieces, ReorderLevel::suggestedOrder($item->available(), $item->reorder_level, $pieces));
        }

        return new LowStockPage(new LengthAwarePaginator($rows, count($found), $filters->perPage, $filters->page), $counts, $withoutLevel);
    }
}
