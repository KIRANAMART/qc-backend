<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Shop;

use App\Http\Api\ProblemException;
use App\Modules\Pricing\Contracts\Coupons\CouponProblemCode;
use App\Modules\Pricing\Domain\Coupons\CouponCart;
use Illuminate\Cache\RateLimiter;

/**
 * POST /customer/v1/pricing/coupons/check. Counts codes we don't know, so nobody finds private codes by trying. After too many,
 * only coupons that everybody finds in the list still get an answer.
 */
final class CheckTypedCode
{
    public function __construct(
        private readonly CheckCoupon $check,
        private readonly RateLimiter $limiter,
    ) {}

    /** @param  string  $visitor  who is typing: "user:<id>" or "ip:<address>" */
    public function __invoke(string $code, CouponCart $cart, ?string $customerId, string $visitor): CouponAnswer
    {
        $key = "coupons.wrong-codes|{$visitor}";
        $answer = ($this->check)($code, $cart, $customerId);
        if ($this->limiter->tooManyAttempts($key, (int) config('pricing.coupons.wrong_codes')) && ! $this->isPublic($answer)) {
            $seconds = $this->limiter->availableIn($key);

            throw new ProblemException(429, 'COUPON_TOO_MANY_TRIES', 'Too many wrong codes. Try again in '.max(1, (int) ceil($seconds / 60)).' minutes.', ['Retry-After' => (string) $seconds]);
        }
        if ($answer->coupon === null) {
            $this->limiter->hit($key, 60 * (int) config('pricing.coupons.wrong_codes_minutes'));
        }

        return $answer;
    }

    private function isPublic(CouponAnswer $answer): bool
    {
        return $answer->coupon !== null && $answer->coupon->is_listed && ($answer->problem === null || $answer->problem->code === CouponProblemCode::MinOrder);
    }
}
