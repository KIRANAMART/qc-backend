<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Enums\CouponAction;
use App\Modules\Pricing\Domain\Models\Coupon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** PATCH /admin/v1/pricing/coupons/{coupon} */
final class UpdateCoupon
{
    public function __construct(
        private readonly CouponAccess $access,
        private readonly SaveCouponPlaces $savePlaces,
        private readonly CouponSnapshot $snapshot,
        private readonly RecordCouponChange $record,
        private readonly CodeIsTaken $taken,
    ) {}

    public function __invoke(string $id, CouponData $data, int $version, ?string $note): Coupon
    {
        try {
            return DB::transaction(fn (): Coupon => $this->change($id, $data, $version, $note));
        } catch (UniqueConstraintViolationException) {
            throw $this->taken->error($data->code);
        }
    }

    private function change(string $id, CouponData $data, int $version, ?string $note): Coupon
    {
        // Orders with this coupon wait until the change is saved, and see the new limits.
        $coupon = $this->access->find($id, lock: true);
        $old = CouponData::of($coupon);
        $this->access->mustChange($old->scope, $old->placeIds);
        $this->access->mustChange($data->scope, $data->placeIds);
        if ($coupon->version !== $version) {
            throw CouponException::changedByOthers($coupon);
        }
        if ($old == $data) {
            return $coupon;
        }
        if ($coupon->first_used_at !== null && ! $old->sameOffer($data)) {
            throw CouponException::offerIsLocked();
        }
        if ($data->totalLimit !== null && $data->totalLimit < $coupon->used_count) {
            throw ValidationException::withMessages(['total_limit' => "Already used {$coupon->used_count} times. Enter {$coupon->used_count} or more."]);
        }

        $before = $this->snapshot->of($coupon);
        $coupon->fill([...$data->columns(), ...$this->record->by(), 'version' => $version + 1])->save();
        ($this->savePlaces)($coupon, $data);
        ($this->record)(CouponAction::Changed, $coupon, $before, $this->snapshot->of($coupon), $note);

        return $coupon;
    }
}
