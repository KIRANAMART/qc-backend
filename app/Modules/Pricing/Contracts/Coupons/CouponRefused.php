<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Coupons;

use App\Http\Api\ProblemException;

/** The coupon can't be used for this order. Let it roll back the order: nothing is placed, and the customer decides again. */
final class CouponRefused extends ProblemException
{
    public function __construct(public readonly CouponProblem $problem)
    {
        parent::__construct(409, $problem->code->value, match ($problem->code) {
            CouponProblemCode::NotFound => 'There is no coupon with this code.',
            CouponProblemCode::Inactive => 'This coupon is not available any more.',
            CouponProblemCode::NotStarted => 'This coupon has not started yet.',
            CouponProblemCode::Expired => 'This coupon has ended.',
            CouponProblemCode::NotHere => 'This coupon does not work for this address.',
            CouponProblemCode::UsedUp => 'This coupon is used up.',
            CouponProblemCode::AlreadyUsed => 'This customer has used the coupon already.',
            CouponProblemCode::MinOrder => 'The items cost less than this coupon needs.',
        }, extensions: array_filter([
            'starts_at' => $problem->startsAt?->format(DATE_ATOM),
            'ends_at' => $problem->endsAt?->format(DATE_ATOM),
            'limit' => $problem->limit,
            'min_order_paise' => $problem->minOrderPaise,
            'missing_paise' => $problem->missingPaise,
        ], fn (mixed $value): bool => $value !== null));
    }
}
