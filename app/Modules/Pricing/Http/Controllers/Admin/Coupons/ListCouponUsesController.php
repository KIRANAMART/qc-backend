<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\Usage\ListCouponUses;
use App\Modules\Pricing\Http\Requests\Admin\Coupons\ListCouponUsesRequest;
use App\Modules\Pricing\Http\Resources\Coupons\CouponUseResource;
use App\Modules\Pricing\Http\Resources\Coupons\UsageNumbersResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Coupons
 */
final class ListCouponUsesController
{
    /**
     * List the orders with a coupon.
     *
     * Newest first, 20 per page (max 100). meta.usage has the numbers for the tiles and tabs, for the same days and place. City heads
     * get only orders of their own cities. Needs permission pricing.coupons.view.
     */
    public function __invoke(string $coupon, ListCouponUsesRequest $request, ListCouponUses $list): AnonymousResourceCollection
    {
        $page = $list(strtolower($coupon), $request->filters(), $request->useStatus(), $request->page(), $request->perPage());

        return CouponUseResource::collection($page->rows->withPath($request->url())->withQueryString())->additional(['meta' => ['usage' => new UsageNumbersResource($page->numbers)]]);
    }
}
