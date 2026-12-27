<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Enums\CouponStatus;
use Illuminate\Validation\ValidationException;

/** A code belongs to one coupon for ever, so the report never mixes two of them. Says whose it is, to staff who may know. */
final class CodeIsTaken
{
    public function __construct(private readonly CouponAccess $access) {}

    public function error(string $code): ValidationException
    {
        $coupon = $this->access->visible()->where('code', $code)->first();
        $ended = $coupon?->terms()->status(now()->toImmutable()) === CouponStatus::Ended;

        return ValidationException::withMessages(['code' => match (true) {
            $coupon === null => 'This code is taken already.',
            $ended => 'This code belongs to a coupon that ended on '.$coupon->ends_at->setTimezone('Asia/Kolkata')->format('j M Y').'.',
            default => 'This code belongs to another coupon.',
        }]);
    }
}
