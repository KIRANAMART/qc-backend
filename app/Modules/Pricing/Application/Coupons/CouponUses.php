<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Enums\CouponUseStatus;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Pricing\Domain\Models\CouponRedemption;
use Illuminate\Support\Facades\DB;

final class CouponUses
{
    /**
     * @param  list<string>  $couponIds
     * @return array<string, int> coupon id => orders of the customer that hold a use; coupons without one are left out
     */
    public function ofCustomer(string $customerId, array $couponIds): array
    {
        return CouponRedemption::query()->whereIn('coupon_id', $couponIds)->where('customer_id', $customerId)->where('status', CouponUseStatus::Counted)
            ->groupBy('coupon_id')->selectRaw('coupon_id, count(*) as uses')->pluck('uses', 'coupon_id')->map(fn (mixed $uses): int => (int) $uses)->all();
    }

    /**
     * Call it with the row of the coupon locked. Not through the model: a use is no change of the coupon, so version and
     * updated_at stay.
     */
    public function add(Coupon $coupon, int $uses): void
    {
        DB::table('pricing.coupons')->where('id', $coupon->id)->update([
            'used_count' => DB::raw("used_count + ({$uses})"),
            'first_used_at' => DB::raw('coalesce(first_used_at, now())'),
        ]);
    }
}
