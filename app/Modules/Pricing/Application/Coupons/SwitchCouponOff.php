<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Enums\CouponAction;
use App\Modules\Pricing\Domain\Models\Coupon;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/pricing/coupons/{coupon}/switch-off. Nobody can use it any more from now on. Orders that used it keep their discount. Twice is the same as once. */
final class SwitchCouponOff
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
            if ($coupon->switched_off_at !== null) {
                return $coupon;
            }
            $before = $this->snapshot->of($coupon);
            $coupon->fill([...$this->record->by(), 'switched_off_at' => now(), 'version' => $coupon->version + 1])->save();
            ($this->record)(CouponAction::SwitchedOff, $coupon, $before, $this->snapshot->of($coupon), $note);

            return $coupon;
        });
    }
}
