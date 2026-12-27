<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use Illuminate\Pagination\LengthAwarePaginator;

final readonly class CouponPage
{
    /**
     * @param  LengthAwarePaginator<int, CouponView>  $rows
     * @param  array{live: int, starts_later: int, finished: int, all: int}  $statusCounts
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $statusCounts,
    ) {}
}
