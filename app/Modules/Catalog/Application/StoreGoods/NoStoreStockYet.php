<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\StoreGoods;

use App\Modules\Catalog\Contracts\StoreGoods\FindsStoreStock;

/** Until the Inventory module exists. */
final class NoStoreStockYet implements FindsStoreStock
{
    public function of(string $storeId, array $packSizeIds): array
    {
        return [];
    }
}
