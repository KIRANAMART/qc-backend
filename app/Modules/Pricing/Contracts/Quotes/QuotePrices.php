<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

/**
 * The bill of a cart: the one place that adds up prices, coupon and fees (KAN-444, docs/quotes.md). For Cart and Orders. Always
 * with the prices of now. It keeps and reserves nothing; HoldsPrices keeps a bill for the checkout.
 */
interface QuotePrices
{
    public function quote(CartToQuote $cart): PriceQuote;
}
