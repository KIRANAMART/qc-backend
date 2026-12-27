<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Usage;

final readonly class UsageReport
{
    /** @param  list<CouponUsage>  $coupons  the most expensive first */
    public function __construct(
        public UsageFilters $filters,
        public UsageNumbers $total,
        public array $coupons,
    ) {}
}
