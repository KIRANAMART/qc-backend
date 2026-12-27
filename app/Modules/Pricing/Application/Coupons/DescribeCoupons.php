<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Enums\CouponUseStatus;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Pricing\Domain\Models\CouponRedemption;

final class DescribeCoupons
{
    public function __construct(
        private readonly CouponPlaceNames $places,
        private readonly CouponAccess $access,
    ) {}

    public function one(Coupon $coupon): CouponView
    {
        $given = (int) CouponRedemption::query()->where('coupon_id', $coupon->id)->where('status', CouponUseStatus::Counted)->sum('discount_paise');

        return $this->describe($coupon, $given);
    }

    /**
     * @param  iterable<Coupon>  $coupons  with their places
     * @return array<string, CouponView> coupon id => view
     */
    public function many(iterable $coupons): array
    {
        $views = [];
        foreach ($coupons as $coupon) {
            $views[$coupon->id] = $this->describe($coupon, null);
        }

        return $views;
    }

    private function describe(Coupon $coupon, ?int $givenPaise): CouponView
    {
        $ids = $coupon->placeIds();

        return new CouponView($coupon, $coupon->terms()->status(now()->toImmutable()), array_values($this->places->of($coupon->scope_type, ...$ids)), $this->access->mayChange($coupon->scope_type, $ids), $givenPaise);
    }
}
