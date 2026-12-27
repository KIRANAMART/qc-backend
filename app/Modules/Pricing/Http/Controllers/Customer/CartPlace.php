<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Pricing\Domain\Coupons\CouponCart;
use App\Modules\Stores\Contracts\Serviceability\ChecksServiceability;
use App\Modules\Stores\Contracts\Serviceability\FindsShopPlace;
use Illuminate\Http\Request;

/**
 * The store and city that a request of a customer is about. With a delivery location only the place itself counts, because a cart
 * is delivered there; without one it is the main store, like on the shop pages.
 */
final class CartPlace
{
    public function __construct(
        private readonly ChecksServiceability $delivery,
        private readonly FindsShopPlace $shop,
    ) {}

    public function cart(Request $request, int $itemTotalPaise): CouponCart
    {
        $pin = DeliveryLocation::from($request);
        $place = $pin === null ? $this->shop->for(null)->serviceability : $this->delivery->at($pin->latitude, $pin->longitude);

        return new CouponCart($place->store?->id, $place->store->cityId ?? $place->city?->id, $itemTotalPaise);
    }
}
