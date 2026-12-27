<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\DescribeCoupons;
use App\Modules\Pricing\Application\Coupons\SwitchCouponOn;
use App\Modules\Pricing\Http\Requests\Admin\Coupons\SwitchCouponRequest;
use App\Modules\Pricing\Http\Resources\Coupons\CouponResource;

/**
 * @tags Coupons
 */
final class SwitchCouponOnController
{
    /**
     * Switch a coupon on again.
     *
     * 409 COUPON_ENDED or COUPON_LIMIT_REACHED when nobody could use it: change its end or total first. Needs permission
     * pricing.coupons.edit.
     */
    public function __invoke(string $coupon, SwitchCouponRequest $request, SwitchCouponOn $switch, DescribeCoupons $describe): CouponResource
    {
        return new CouponResource($describe->one($switch(strtolower($coupon), $request->note())));
    }
}
