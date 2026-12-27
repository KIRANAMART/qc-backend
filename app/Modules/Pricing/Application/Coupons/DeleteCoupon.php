<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Enums\CouponAction;
use Illuminate\Support\Facades\DB;

/** DELETE /admin/v1/pricing/coupons/{coupon}: only while nobody ever used it. Its code is free again, its history stays. */
final class DeleteCoupon
{
    public function __construct(
        private readonly CouponAccess $access,
        private readonly CouponSnapshot $snapshot,
        private readonly RecordCouponChange $record,
    ) {}

    public function __invoke(string $id): void
    {
        DB::transaction(function () use ($id): void {
            $coupon = $this->access->find($id, lock: true);
            $this->access->mustChange($coupon->scope_type, $coupon->placeIds());
            if ($coupon->first_used_at !== null) {
                throw CouponException::alreadyUsed();
            }
            $before = $this->snapshot->of($coupon);
            $coupon->delete();
            ($this->record)(CouponAction::Deleted, $coupon, $before, null);
        });
    }
}
