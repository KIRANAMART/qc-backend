<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\StoreGoods\FindsStorePrices;
use App\Modules\Pricing\Domain\Models\StorePrice;

/** Prices of our own store for the shop pages (Catalog\Contracts\StoreGoods). */
final class FindStorePrices implements FindsStorePrices
{
    public function of(string $storeId, array $packSizeIds): array
    {
        return StorePrice::query()->toBase()->where('store_id', $storeId)->whereIn('pack_size_id', $packSizeIds)->whereNotNull('price_paise')
            ->pluck('price_paise', 'pack_size_id')->map(fn (mixed $price): int => (int) $price)->all();
    }
}
