<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Identity\Contracts\CurrentCustomer;
use App\Modules\Pricing\Application\Coupons\Shop\CheckTypedCode;
use App\Modules\Pricing\Contracts\Quotes\CartToQuote;
use App\Modules\Pricing\Contracts\Quotes\HoldsPrices;
use App\Modules\Pricing\Contracts\Quotes\QuotePrices;
use App\Modules\Pricing\Http\Requests\Customer\QuoteCartRequest;
use App\Modules\Pricing\Http\Resources\Customer\QuoteResource;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Illuminate\Http\JsonResponse;

/**
 * @tags Prices and bill
 */
final class QuoteCartController
{
    /**
     * Work out the bill of a cart.
     *
     * Every amount comes from here; the app adds nothing up. Items that nobody can get are not on the bill, see lines.*.status.
     * Send seen_price_paise and seen_fees to hear what changed and if the customer has to say yes. With keep_prices at the start
     * of the checkout the prices count for 10 minutes: kept has the id. It is null while the cart can't be ordered (can_order). No
     * stock and no coupon is reserved. 429 COUPON_TOO_MANY_TRIES after 10 unknown codes, so take an unknown code out of the cart.
     *
     * @unauthenticated
     */
    #[HeaderParameter(DeliveryLocation::HEADER, 'Latitude,longitude of the delivery address. Without it: prices and fees of the main store, and nothing can be ordered.', required: false, type: 'string', example: '12.978400,77.640800')]
    public function __invoke(QuoteCartRequest $request, CartPlace $place, QuotePrices $prices, HoldsPrices $holds, CheckTypedCode $codes, CurrentCustomer $customer): JsonResponse
    {
        $customerId = $customer->id();
        $code = $request->couponCode();
        $serviceability = $place->serviceability($request);
        if ($code !== null) {
            // Else this would be a way around the limit for wrong codes. The answer itself comes with the bill.
            $codes($code, CartPlace::couponCart($serviceability, 0), $customerId, $customerId === null ? "ip:{$request->ip()}" : "user:{$customerId}");
        }
        $quote = $prices->quote(new CartToQuote(
            items: $request->items(),
            place: $serviceability,
            addressKnown: DeliveryLocation::from($request) !== null,
            couponCode: $code,
            customerId: $customerId,
            seenFees: $request->seenFees(),
        ));
        $held = $request->keepsPrices() && $quote->canOrder ? $holds->hold($quote, $customerId) : null;

        // Always 200: mostly nothing is saved.
        return (new QuoteResource($quote, $held, $serviceability->store?->name))->response()->setStatusCode(200);
    }
}
