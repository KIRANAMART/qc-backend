<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

/**
 * Keeps a bill for the checkout, so the customer pays the prices they saw when it started. For Cart and Orders. Only prices are
 * kept: stock and the use of the coupon are not reserved.
 */
interface HoldsPrices
{
    /** @param  PriceQuote  $quote  one with canOrder */
    public function hold(PriceQuote $quote, ?string $customerId): HeldQuote;

    /**
     * @param  string|null  $customerId  the same as when it was kept; for anybody else it does not exist
     *
     * @throws HeldQuoteEnded the time is over, or there is no such bill: ask QuotePrices again and show what changed
     */
    public function find(string $id, ?string $customerId): HeldQuote;
}
