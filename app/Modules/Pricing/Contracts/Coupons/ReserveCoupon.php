<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Coupons;

/**
 * For Orders (KAN-86): takes one use of the coupon while the order is placed.
 *
 * Call it inside the DB transaction of the order and as late as possible, because orders with the same coupon wait for each
 * other until that transaction ends. If the order fails, the use is gone with it. Safe to call twice for the same order.
 * A failed payment that the customer may try again keeps its use; give it back when the order is really cancelled.
 */
interface ReserveCoupon
{
    /** @throws CouponRefused every rule is checked again here, with the numbers of this moment */
    public function reserve(CouponOrder $order): ReservedCoupon;
}
