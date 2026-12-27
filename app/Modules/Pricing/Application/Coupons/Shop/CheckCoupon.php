<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Shop;

use App\Modules\Pricing\Application\Coupons\CouponPlaceNames;
use App\Modules\Pricing\Application\Coupons\CouponUses;
use App\Modules\Pricing\Contracts\Coupons\CouponProblem;
use App\Modules\Pricing\Contracts\Coupons\CouponProblemCode;
use App\Modules\Pricing\Domain\Coupons\CouponCart;
use App\Modules\Pricing\Domain\Coupons\CouponCode;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\Coupon;

/** Does this coupon work for this cart, and what does it save? For the check in the cart, and for the bill (KAN-444). Reserves nothing. */
final class CheckCoupon
{
    public function __construct(
        private readonly CouponUses $uses,
        private readonly CouponPlaceNames $places,
    ) {}

    /** @param  string|null  $customerId  null = a guest, whose own limit is checked after login */
    public function __invoke(string $code, CouponCart $cart, ?string $customerId): CouponAnswer
    {
        $code = CouponCode::clean($code);
        $coupon = CouponCode::isValid($code) ? Coupon::query()->with('places')->where('code', $code)->first() : null;
        if ($coupon === null) {
            return new CouponAnswer($code, null, new CouponProblem(CouponProblemCode::NotFound));
        }

        return $this->answer($coupon, $cart, $customerId === null ? 0 : $this->uses->ofCustomer($customerId, [$coupon->id])[$coupon->id] ?? 0);
    }

    public function answer(Coupon $coupon, CouponCart $cart, int $usesOfCustomer): CouponAnswer
    {
        $problem = $coupon->terms()->problem($cart, $usesOfCustomer, now()->toImmutable());

        return new CouponAnswer($coupon->code, $coupon, $problem, $problem === null ? $coupon->discount()->on($cart->itemTotalPaise) : 0, $this->cityNames($coupon));
    }

    /** @return list<string>|null */
    private function cityNames(Coupon $coupon): ?array
    {
        if ($coupon->scope_type === RuleScope::All) {
            return null;
        }
        $names = array_column($this->places->of(RuleScope::City, ...$coupon->places->pluck('city_id')->unique()->all()), 'name');
        sort($names);

        return $names;
    }
}
