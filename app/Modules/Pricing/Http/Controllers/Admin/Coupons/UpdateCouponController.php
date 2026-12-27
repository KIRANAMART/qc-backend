<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\DescribeCoupons;
use App\Modules\Pricing\Application\Coupons\UpdateCoupon;
use App\Modules\Pricing\Http\Requests\Admin\Coupons\UpdateCouponRequest;
use App\Modules\Pricing\Http\Resources\Coupons\CouponResource;

/**
 * @tags Coupons
 */
final class UpdateCouponController
{
    /**
     * Change a coupon.
     *
     * Send the whole form. It counts at once. After the first use the code, discount, minimum and start are locked: 409
     * COUPON_OFFER_LOCKED. 409 COUPON_VERSION_CONFLICT when somebody else was faster. A total below the uses so far is a 400 on
     * total_limit. A coupon that is switched off stays off. Needs permission pricing.coupons.edit.
     */
    public function __invoke(string $coupon, UpdateCouponRequest $request, UpdateCoupon $update, DescribeCoupons $describe): CouponResource
    {
        return new CouponResource($describe->one($update(strtolower($coupon), $request->form(), $request->version(), $request->changeNote())));
    }
}
