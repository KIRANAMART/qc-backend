<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Catalog\Contracts\StoreGoods\ClearsShopLists;
use App\Modules\Inventory\Domain\Models\StockItem;

/** The shop keeps its lists for a minute. Only sold out and back in stock can't wait for that. */
final class ClearShopsOf
{
    public function __construct(private readonly ClearsShopLists $shopLists) {}

    /** @param  list<StockItem>  $items  that are sold out now, or back */
    public function __invoke(array $items): void
    {
        $stores = $locations = $cities = [];
        foreach ($items as $item) {
            match (true) {
                $item->location_id !== null => $locations[$item->location_id] = $item->location_id,
                $item->vendor_id !== null => $cities[$item->city_id] = $item->city_id,
                default => $stores[(string) $item->store_id] = (string) $item->store_id,
            };
        }
        $this->shopLists->clearAfterCommit(array_values($stores), array_values($locations), array_values($cities));
    }
}
