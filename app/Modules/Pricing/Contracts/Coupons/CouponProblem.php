<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Coupons;

use DateTimeImmutable;

/** Why a coupon can't be used, with what the text for the customer needs. Only the fields of the code are filled. */
final readonly class CouponProblem
{
    public function __construct(
        public CouponProblemCode $code,
        /** COUPON_NOT_STARTED */
        public ?DateTimeImmutable $startsAt = null,
        /** COUPON_EXPIRED: the last second it worked */
        public ?DateTimeImmutable $endsAt = null,
        /** COUPON_USED_UP: orders in total. COUPON_ALREADY_USED: orders of each customer. */
        public ?int $limit = null,
        /** COUPON_MIN_ORDER */
        public ?int $minOrderPaise = null,
        /** COUPON_MIN_ORDER: how much more the cart needs */
        public ?int $missingPaise = null,
    ) {}
}
