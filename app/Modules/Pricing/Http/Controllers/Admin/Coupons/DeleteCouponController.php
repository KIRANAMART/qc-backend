<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\DeleteCoupon;
use Illuminate\Http\Response;

/**
 * @tags Coupons
 */
final class DeleteCouponController
{
    /**
     * Delete a coupon.
     *
     * Only while nobody ever used it, else 409 COUPON_HAS_USES. Its code is free again. Needs permission pricing.coupons.delete.
     */
    public function __invoke(string $coupon, DeleteCoupon $delete): Response
    {
        $delete(strtolower($coupon));

        return response()->noContent();
    }
}
