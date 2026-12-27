<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Http\Api\ProblemException;
use App\Modules\Pricing\Domain\Enums\CouponStatus;
use App\Modules\Pricing\Domain\Models\Coupon;

/** Business rule errors when staff change coupons (docs/coupons.md). */
final class CouponException extends ProblemException
{
    public static function changedByOthers(Coupon $coupon): self
    {
        return new self(409, 'COUPON_VERSION_CONFLICT', ($coupon->updated_by_name ?? 'Someone else').' changed this coupon a moment ago. Nothing was saved. Load the new values and try again.',
            extensions: ['changed_by' => $coupon->updated_by_name]);
    }

    public static function offerIsLocked(): self
    {
        return new self(409, 'COUPON_OFFER_LOCKED', 'Customers have used this coupon, so its code, discount, minimum and start stay as they are. Make a copy for other values.');
    }

    public static function alreadyUsed(): self
    {
        return new self(409, 'COUPON_HAS_USES', 'A customer has used this coupon, so it stays for the report. You can switch it off.');
    }

    public static function cannotSwitchOn(CouponStatus $status): self
    {
        return $status === CouponStatus::Ended
            ? new self(409, 'COUPON_ENDED', 'This coupon has ended. Give it a later end date first.')
            : new self(409, 'COUPON_LIMIT_REACHED', 'All orders of this coupon are used. Raise the total first.');
    }
}
