<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Enums\CouponStatus;
use App\Modules\Pricing\Domain\Models\Coupon;

final readonly class CouponView
{
    /** @param  list<array{id: string, name: string, code: string, city_id: string}>  $places  empty for all cities */
    public function __construct(
        public Coupon $coupon,
        public CouponStatus $status,
        public array $places,
        public bool $mayChange,
        /** Of all orders that count; only asked for one coupon. */
        public ?int $discountGivenPaise = null,
    ) {}
}
