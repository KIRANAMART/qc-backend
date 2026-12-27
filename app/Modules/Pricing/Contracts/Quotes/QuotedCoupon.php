<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

use App\Modules\Pricing\Contracts\Coupons\CouponProblem;

/** The coupon of a bill. With a problem it takes nothing off; COUPON_MIN_ORDER can still solve itself. */
final readonly class QuotedCoupon
{
    public function __construct(
        /** Without spaces, in capitals. */
        public string $code,
        public int $discountPaise,
        public ?CouponProblem $problem,
    ) {}
}
