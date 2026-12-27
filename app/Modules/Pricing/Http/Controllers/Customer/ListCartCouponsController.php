<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Identity\Contracts\CurrentCustomer;
use App\Modules\Pricing\Application\Coupons\Shop\ListCouponsForCart;
use App\Modules\Pricing\Http\Requests\Customer\ListCartCouponsRequest;
use App\Modules\Pricing\Http\Resources\Customer\CartCouponResource;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Coupons
 */
final class ListCartCouponsController
{
    /**
     * List the coupons for a cart.
     *
     * First what works now, the largest saving first; then what only needs a bigger cart. At most 20. Coupons by code only are
     * never in it. No login needed; signed-in customers don't get coupons they have used up.
     *
     * @unauthenticated
     */
    #[HeaderParameter(DeliveryLocation::HEADER, 'Latitude,longitude of the delivery address. Without it: coupons of the main store.', required: false, type: 'string', example: '12.978400,77.640800')]
    public function __invoke(ListCartCouponsRequest $request, CartPlace $place, ListCouponsForCart $list, CurrentCustomer $customer): AnonymousResourceCollection
    {
        return CartCouponResource::collection($list($place->cart($request, $request->itemTotalPaise()), $customer->id()));
    }
}
