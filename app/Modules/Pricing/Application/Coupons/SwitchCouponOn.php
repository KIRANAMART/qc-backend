<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Enums\CouponAction;
use App\Modules\Pricing\Domain\Enums\CouponStatus;
use App\Modules\Pricing\Domain\Models\Coupon;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/pricing/coupons/{coupon}/switch-on. Only while it still has time and uses left. Twice is the same as once. */
final class SwitchCouponOn
{
    public function __construct(
        private readonly CouponAccess $access,
        private readonly CouponSnapshot $snapshot,
        private readonly RecordCouponChange $record,
    ) {}

    public function __invoke(string $id, ?string $note): Coupon
    {
        return DB::transaction(function () use ($id, $note): Coupon {
            $coupon = $this->access->find($id, lock: true);
            $this->access->mustChange($coupon->scope_type, $coupon->placeIds());
            if ($coupon->switched_off_at === null) {
                return $coupon;
            }
            $before = $this->snapshot->of($coupon);
            $coupon->switched_off_at = null;
            $status = $coupon->terms()->status(now()->toImmutable());
            if ($status === CouponStatus::Ended || $status === CouponStatus::UsedUp) {
                throw CouponException::cannotSwitchOn($status);
            }
            $coupon->fill([...$this->record->by(), 'switched_off_at' => null, 'version' => $coupon->version + 1])->save();
            ($this->record)(CouponAction::SwitchedOn, $coupon, $before, $this->snapshot->of($coupon), $note);

            return $coupon;
        });
    }
}
