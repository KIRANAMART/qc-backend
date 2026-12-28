<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\PackSizes;

/** Tax, shelf life and kind of goods, for purchase orders, goods receipts and batches (KAN-501). */
interface FindsSupplyFacts
{
    /**
     * @param  list<string>  $packSizeIds
     * @return array<string, SupplyFacts> pack size id => facts; unknown ids are left out
     */
    public function of(array $packSizeIds): array;
}
