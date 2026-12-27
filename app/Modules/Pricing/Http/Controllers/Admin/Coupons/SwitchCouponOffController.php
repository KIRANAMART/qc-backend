<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\DescribeCoupons;
use App\Modules\Pricing\Application\Coupons\SwitchCouponOff;
use App\Modules\Pricing\Http\Requests\Admin\Coupons\SwitchCouponRequest;
use App\Modules\Pricing\Http\Resources\Coupons\CouponResource;

/**
 * @tags Coupons
 */
final class SwitchCouponOffController
{
    /**
     * Switch a coupon off.
     *
     * For everybody at once, also in open carts. Orders that used it keep their discount. Needs permission pricing.coupons.edit.
     */
    public function __invoke(string $coupon, SwitchCouponRequest $request, SwitchCouponOff $switch, DescribeCoupons $describe): CouponResource
    {
        return new CouponResource($describe->one($switch(strtolower($coupon), $request->note())));
    }
}
