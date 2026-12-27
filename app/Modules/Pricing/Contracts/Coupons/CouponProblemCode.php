<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Coupons;

/** Why a coupon can't be used. The apps pick their text by this code. */
enum CouponProblemCode: string
{
    /** Also for a coupon that was deleted. */
    case NotFound = 'COUPON_NOT_FOUND';
    /** Staff switched it off. */
    case Inactive = 'COUPON_INACTIVE';
    case NotStarted = 'COUPON_NOT_STARTED';
    case Expired = 'COUPON_EXPIRED';
    /** It is for other cities or stores. */
    case NotHere = 'COUPON_NOT_HERE';
    /** All customers together reached the limit. */
    case UsedUp = 'COUPON_USED_UP';
    /** This customer reached the limit. */
    case AlreadyUsed = 'COUPON_ALREADY_USED';
    /** The only one that can solve itself: the coupon waits in the cart until the cart is big enough. */
    case MinOrder = 'COUPON_MIN_ORDER';
}
