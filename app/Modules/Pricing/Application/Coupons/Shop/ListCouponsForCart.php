<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Shop;

use App\Modules\Pricing\Application\Coupons\CouponUses;
use App\Modules\Pricing\Contracts\Coupons\CouponProblemCode;
use App\Modules\Pricing\Domain\Coupons\CouponCart;
use App\Modules\Pricing\Domain\Models\Coupon;

/**
 * GET /customer/v1/pricing/coupons: what works for this cart, the largest saving first; then what only needs a bigger cart, the
 * smallest missing amount first. All others are left out, also those by code only.
 */
final class ListCouponsForCart
{
    public function __construct(
        private readonly CheckCoupon $check,
        private readonly CouponUses $uses,
    ) {}

    /** @return list<CouponAnswer> */
    public function __invoke(CouponCart $cart, ?string $customerId): array
    {
        $now = now()->startOfSecond();
        $coupons = Coupon::query()->with('places')->where('is_listed', true)->whereNull('switched_off_at')->where('starts_at', '<=', $now)->where('ends_at', '>=', $now)->get();
        $uses = $customerId === null ? [] : $this->uses->ofCustomer($customerId, array_values($coupons->modelKeys()));

        return $coupons->map(fn (Coupon $coupon): CouponAnswer => $this->check->answer($coupon, $cart, $uses[$coupon->id] ?? 0))
            ->filter(fn (CouponAnswer $answer): bool => $answer->problem === null || $answer->problem->code === CouponProblemCode::MinOrder)
            ->sortBy(fn (CouponAnswer $answer): array => [
                $answer->problem === null ? 0 : 1,
                $answer->problem === null ? -$answer->savingPaise : (int) $answer->problem->missingPaise,
                (int) $answer->coupon?->ends_at->getTimestamp(),
                $answer->code,
            ])
            ->take((int) config('pricing.coupons.list_max'))->values()->all();
    }
}
