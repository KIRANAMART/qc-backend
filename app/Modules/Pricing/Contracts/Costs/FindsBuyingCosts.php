<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Costs;

/** What we paid for our own goods. Staff only: never show it to customers or vendors. */
interface FindsBuyingCosts
{
    /**
     * @param  list<string>  $packSizeIds
     * @return array<string, int> pack size id => buying cost of a piece in paise, with GST; unknown ones are left out
     */
    public function of(string $storeId, array $packSizeIds): array;
}
