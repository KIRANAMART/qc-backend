<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\ListCoupons;
use App\Modules\Pricing\Http\Requests\Admin\Coupons\ListCouponsRequest;
use App\Modules\Pricing\Http\Resources\Coupons\CouponResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Coupons
 */
final class ListCouponsController
{
    /**
     * List the coupons.
     *
     * The next one to end first, 20 per page (max 100); finished ones the latest first. meta.status_counts has the numbers for the
     * tabs, for the same search and place. Coupons of cities you don't work in are left out. Needs permission pricing.coupons.view.
     */
    public function __invoke(ListCouponsRequest $request, ListCoupons $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());

        return CouponResource::collection($page->rows->withPath($request->url())->withQueryString())->additional(['meta' => ['status_counts' => $page->statusCounts]]);
    }
}
