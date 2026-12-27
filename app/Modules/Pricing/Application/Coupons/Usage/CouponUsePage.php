<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Usage;

use Illuminate\Pagination\LengthAwarePaginator;

final readonly class CouponUsePage
{
    /** @param  LengthAwarePaginator<int, CouponUseView>  $rows */
    public function __construct(
        public LengthAwarePaginator $rows,
        /** For the tabs and the tiles: without the filter for counted or given back. */
        public UsageNumbers $numbers,
    ) {}
}
