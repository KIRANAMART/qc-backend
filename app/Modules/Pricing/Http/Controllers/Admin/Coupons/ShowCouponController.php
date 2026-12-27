<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\CouponAccess;
use App\Modules\Pricing\Application\Coupons\DescribeCoupons;
use App\Modules\Pricing\Http\Resources\Coupons\CouponResource;

/**
 * @tags Coupons
 */
final class ShowCouponController
{
    /**
     * Show a coupon.
     *
     * With the discount given so far. A coupon of a city you don't work in is 404. Needs permission pricing.coupons.view.
     */
    public function __invoke(string $coupon, CouponAccess $access, DescribeCoupons $describe): CouponResource
    {
        return new CouponResource($describe->one($access->find(strtolower($coupon))));
    }
}
