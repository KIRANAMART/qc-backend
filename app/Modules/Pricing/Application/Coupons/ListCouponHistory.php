<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Models\CouponChange;
use Illuminate\Pagination\CursorPaginator;

/** GET /admin/v1/pricing/coupons/{coupon}/history, newest first. */
final class ListCouponHistory
{
    public function __construct(private readonly CouponAccess $access) {}

    /** @return CursorPaginator<int, CouponChange> */
    public function __invoke(string $couponId, int $perPage): CursorPaginator
    {
        return CouponChange::query()->where('coupon_id', $this->access->find($couponId)->id)->orderByDesc('changed_at')->orderByDesc('id')->cursorPaginate($perPage)->withQueryString();
    }
}
