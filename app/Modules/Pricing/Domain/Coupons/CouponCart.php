<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Coupons;

/** What the rules need to know about a cart. */
final readonly class CouponCart
{
    public function __construct(
        /** Our store that delivers. Null = only vendors deliver there. */
        public ?string $storeId,
        public ?string $cityId,
        /** With GST, before the coupon and without fees. */
        public int $itemTotalPaise,
    ) {}
}
