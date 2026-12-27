<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Contracts\Coupons\ReleaseCoupon;
use App\Modules\Pricing\Domain\Enums\CouponUseStatus;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Pricing\Domain\Models\CouponRedemption;
use Illuminate\Support\Facades\DB;

/** Gives the use of a cancelled order back. The coupon goes on where it stopped; one that ended stays ended. */
final class GiveCouponBack implements ReleaseCoupon
{
    public function __construct(private readonly CouponUses $uses) {}

    public function release(string $orderId): bool
    {
        return DB::transaction(function () use ($orderId): bool {
            $couponId = CouponRedemption::query()->where('order_id', $orderId)->value('coupon_id');
            if ($couponId === null) {
                return false;
            }
            // The coupon first, like TakeCoupon, so the two never wait for each other.
            $coupon = Coupon::query()->lockForUpdate()->findOrFail($couponId);
            $given = CouponRedemption::query()->where('order_id', $orderId)->where('status', CouponUseStatus::Counted)
                ->update(['status' => CouponUseStatus::GivenBack, 'given_back_at' => now()]);
            if ($given === 1) {
                $this->uses->add($coupon, -1);
            }

            return $given === 1;
        });
    }
}
