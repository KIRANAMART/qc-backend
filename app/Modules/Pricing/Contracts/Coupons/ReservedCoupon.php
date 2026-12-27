<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Coupons;

/** What the order keeps of its coupon. */
final readonly class ReservedCoupon
{
    public function __construct(
        public string $couponId,
        public string $code,
        /** Compare it with the bill the customer agreed to before you go on. */
        public int $discountPaise,
    ) {}
}
