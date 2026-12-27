<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Enums\CouponAction;
use App\Modules\Pricing\Domain\Models\Coupon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/pricing/coupons */
final class CreateCoupon
{
    public function __construct(
        private readonly CouponAccess $access,
        private readonly SaveCouponPlaces $savePlaces,
        private readonly CouponSnapshot $snapshot,
        private readonly RecordCouponChange $record,
        private readonly CodeIsTaken $taken,
    ) {}

    public function __invoke(CouponData $data): Coupon
    {
        $this->access->mustChange($data->scope, $data->placeIds);

        try {
            return DB::transaction(function () use ($data): Coupon {
                $by = $this->record->by();
                $coupon = new Coupon($data->columns());
                $coupon->fill([...$by, 'created_by_id' => $by['updated_by_id'], 'created_by_name' => $by['updated_by_name']])->save();
                ($this->savePlaces)($coupon, $data);
                ($this->record)(CouponAction::Added, $coupon, null, $this->snapshot->of($coupon));

                return $coupon;
            });
        } catch (UniqueConstraintViolationException) {
            return $this->sentTwice($data) ?? throw $this->taken->error($data->code);
        }
    }

    /** The same form of the same person once more, for example after a lost connection: the coupon that is there already. */
    private function sentTwice(CouponData $data): ?Coupon
    {
        $coupon = Coupon::query()->where('code', $data->code)->first();

        return $coupon !== null && $coupon->version === 1 && $coupon->created_by_id === $this->record->by()['updated_by_id'] && CouponData::of($coupon) == $data ? $coupon : null;
    }
}
