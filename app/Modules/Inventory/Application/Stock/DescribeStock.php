<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;

/** Names and pictures of stock items, as they are now. */
final class DescribeStock
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly FindsDarkStores $stores,
    ) {}

    /**
     * @param  list<StockItem>  $items
     * @return list<StockItemView>
     */
    public function many(array $items): array
    {
        $ids = array_values(array_unique(array_map(fn (StockItem $item): string => $item->pack_size_id, $items)));
        [$packSizes, $pictures, $stores] = [$this->packSizes->byIds($ids), $this->packSizes->pictures($ids), $this->stores->all()];

        return array_map(fn (StockItem $item): StockItemView => new StockItemView(
            $item, $stores[$item->store_id], $packSizes[$item->pack_size_id] ?? null, $pictures[$item->pack_size_id] ?? null), $items);
    }

    public function one(StockItem $item): StockItemView
    {
        return $this->many([$item])[0];
    }
}
