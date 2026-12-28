<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Stock;

/**
 * For the cart and the checkout (KAN-85): how many pieces can be had of each line? It keeps nothing. Whether somebody sells
 * the product at a place, and for how much, is the question of Catalog\Contracts\Listings\FindsOffers.
 */
interface CheckAvailability
{
    /**
     * @param  list<StockLine>  $lines
     * @return list<AvailableLine> in the same order; goods nobody has a number for are 0
     */
    public function of(array $lines): array;
}
