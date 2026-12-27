<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\Usage\ReportCouponUsage;
use App\Modules\Pricing\Http\Requests\Admin\Coupons\CouponUsageRequest;
use App\Modules\Pricing\Http\Resources\Coupons\UsageReportResource;

/**
 * @tags Coupons
 */
final class ShowCouponReportController
{
    /**
     * Show what coupons cost.
     *
     * Coupons that were used in these days, the largest discount first. City heads get only orders of their own cities. Needs
     * permission pricing.coupons.view.
     */
    public function __invoke(CouponUsageRequest $request, ReportCouponUsage $report): UsageReportResource
    {
        return new UsageReportResource($report($request->filters()));
    }
}
