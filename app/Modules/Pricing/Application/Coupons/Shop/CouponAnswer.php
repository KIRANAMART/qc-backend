<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Shop;

use App\Modules\Pricing\Contracts\Coupons\CouponProblem;
use App\Modules\Pricing\Domain\Models\Coupon;

/** Does a coupon work for a cart? */
final readonly class CouponAnswer
{
    /** @param  list<string>|null  $cityNames  null = all our cities */
    public function __construct(
        public string $code,
        /** Null = we don't know the code. */
        public ?Coupon $coupon,
        /** Null = it works. */
        public ?CouponProblem $problem,
        public int $savingPaise = 0,
        public ?array $cityNames = null,
    ) {}
}
