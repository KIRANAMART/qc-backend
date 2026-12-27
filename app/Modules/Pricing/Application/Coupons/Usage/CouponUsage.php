<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Usage;

use App\Modules\Pricing\Application\Coupons\CouponView;

final readonly class CouponUsage
{
    public function __construct(
        public CouponView $coupon,
        public UsageNumbers $numbers,
    ) {}
}
