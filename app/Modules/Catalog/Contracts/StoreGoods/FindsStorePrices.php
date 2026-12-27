<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\StoreGoods;

/** Our own selling prices in a dark store. The Pricing module binds the real one (KAN-83); until then there are none (NoStorePricesYet). */
interface FindsStorePrices
{
    /**
     * @param  list<string>  $packSizeIds
     * @return array<string, int> pack size id => selling price in paise, including GST; without a price it is left out
     */
    public function of(string $storeId, array $packSizeIds): array;
}
