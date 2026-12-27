<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\ListCouponHistory;
use App\Modules\Pricing\Http\Requests\PageRequest;
use App\Modules\Pricing\Http\Resources\Coupons\CouponChangeResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Coupons
 */
final class ListCouponHistoryController
{
    /**
     * List the changes of a coupon.
     *
     * Newest first, 20 at a time (max 100); go on with meta.next_cursor. Needs permission pricing.coupons.view.
     */
    public function __invoke(string $coupon, PageRequest $request, ListCouponHistory $list): AnonymousResourceCollection
    {
        return CouponChangeResource::collection($list(strtolower($coupon), $request->perPage()));
    }
}
