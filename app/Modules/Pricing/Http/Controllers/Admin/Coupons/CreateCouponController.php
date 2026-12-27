<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\CreateCoupon;
use App\Modules\Pricing\Application\Coupons\DescribeCoupons;
use App\Modules\Pricing\Http\Requests\Admin\Coupons\CouponRequest;
use App\Modules\Pricing\Http\Resources\Coupons\CouponResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Coupons
 */
final class CreateCouponController
{
    /**
     * Add a coupon.
     *
     * It goes live by itself at its start time, or at once. A code that another coupon has, also a finished one, is a 400 on code. The
     * same form sent twice adds one coupon. 403 for places you don't look after. Needs permission pricing.coupons.create.
     *
     * @status 201
     */
    public function __invoke(CouponRequest $request, CreateCoupon $create, DescribeCoupons $describe): JsonResponse
    {
        return (new CouponResource($describe->one($create($request->form()))))->response()->setStatusCode(201);
    }
}
