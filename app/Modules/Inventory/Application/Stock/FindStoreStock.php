<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Catalog\Contracts\StoreGoods\FindsStoreStock;
use App\Modules\Inventory\Domain\Models\StockItem;

/** What customers can buy from our own store, for the shop, search and bill (Catalog\Contracts\StoreGoods). */
final class FindStoreStock implements FindsStoreStock
{
    public function of(string $storeId, array $packSizeIds): array
    {
        return StockItem::ours()->toBase()->where('store_id', $storeId)->whereIn('pack_size_id', $packSizeIds)->where('kept', true)
            ->selectRaw('pack_size_id, on_hand - reserved as available')->pluck('available', 'pack_size_id')
            ->map(fn (mixed $pieces): int => (int) $pieces)->all();
    }
}
