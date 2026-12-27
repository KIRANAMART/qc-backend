<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Customer;

use App\Modules\Identity\Contracts\CurrentCustomer;
use App\Modules\Pricing\Contracts\Quotes\HoldsPrices;
use App\Modules\Pricing\Http\Resources\Customer\QuoteResource;

/**
 * @tags Prices and bill
 */
final class ShowQuoteController
{
    /**
     * Show a bill that is kept for the checkout.
     *
     * 409 PRICE_QUOTE_EXPIRED when the 10 minutes are over, and also for an unknown id or one of somebody else: ask for a new
     * bill. The same customer must be signed in as when it was made; a bill of a guest is gone after login.
     *
     * @unauthenticated
     */
    public function __invoke(string $quote, HoldsPrices $holds, CurrentCustomer $customer): QuoteResource
    {
        $held = $holds->find($quote, $customer->id());

        return new QuoteResource($held->quote, $held);
    }
}
