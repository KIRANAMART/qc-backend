<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Coupons;

/**
 * For Orders (KAN-86): gives the use back when the whole order is cancelled, or was never paid. Not for a missing or returned
 * item. Safe to call twice, and for orders without a coupon. Call it inside the DB transaction of the cancellation.
 */
interface ReleaseCoupon
{
    /** @return bool true when a use was given back just now */
    public function release(string $orderId): bool;
}
