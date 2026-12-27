<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\StoreGoods;

use App\Modules\Catalog\Contracts\StoreGoods\FindsStorePrices;

/** Until the Pricing module exists. */
final class NoStorePricesYet implements FindsStorePrices
{
    public function of(string $storeId, array $packSizeIds): array
    {
        return [];
    }
}
