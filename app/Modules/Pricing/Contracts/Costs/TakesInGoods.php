<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Costs;

use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** Goods came from a supplier (KAN-501): saves what they cost, and no price of the store stays above a lower MRP on the pack. */
interface TakesInGoods
{
    /**
     * Inside the transaction of the receipt, as its last step: prices are locked last.
     *
     * @param  list<BoughtGoods>  $goods
     * @param  string  $reference  "GR-000037", for the price history
     */
    public function __invoke(DarkStoreSummary $store, array $goods, string $reference): void;
}
