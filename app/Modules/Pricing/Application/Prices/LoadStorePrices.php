<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Pricing\Domain\Models\StorePrice;

/** Saved prices by store and pack size. */
final class LoadStorePrices
{
    /**
     * @param  list<string>  $storeIds
     * @param  list<string>  $packSizeIds
     * @return array<string, array<string, StorePrice>> store id => pack size id => price
     */
    public function __invoke(array $storeIds, array $packSizeIds): array
    {
        $rows = [];
        if ($storeIds !== [] && $packSizeIds !== []) {
            foreach (StorePrice::query()->whereIn('store_id', $storeIds)->whereIn('pack_size_id', $packSizeIds)->get() as $row) {
                $rows[$row->store_id][$row->pack_size_id] = $row;
            }
        }

        return $rows;
    }
}
