<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Customer;

use App\Http\Api\DeliveryLocation;
use App\Modules\Identity\Contracts\CurrentCustomer;
use App\Modules\Pricing\Application\Coupons\Shop\CheckTypedCode;
use App\Modules\Pricing\Http\Requests\Customer\CheckCouponRequest;
use App\Modules\Pricing\Http\Resources\Customer\CouponCheckResource;
use Dedoc\Scramble\Attributes\HeaderParameter;

/**
 * @tags Coupons
 */
final class CheckCouponController
{
    /**
     * Check a coupon code for a cart.
     *
     * Always 200 for a code we can answer: works, or problem with its code and values. It reserves nothing; the order checks the
     * coupon again with the prices of the server. No login needed; the limit for each customer is checked after login. 429
     * COUPON_TOO_MANY_TRIES after 10 unknown codes in 10 minutes; coupons from the list still work then.
     *
     * @unauthenticated
     */
    #[HeaderParameter(DeliveryLocation::HEADER, 'Latitude,longitude of the delivery address. Without it: coupons of the main store.', required: false, type: 'string', example: '12.978400,77.640800')]
    public function __invoke(CheckCouponRequest $request, CartPlace $place, CheckTypedCode $check, CurrentCustomer $customer): CouponCheckResource
    {
        $id = $customer->id();

        return new CouponCheckResource($check($request->code(), $place->cart($request, $request->itemTotalPaise()), $id, $id === null ? "ip:{$request->ip()}" : "user:{$id}"));
    }
}
