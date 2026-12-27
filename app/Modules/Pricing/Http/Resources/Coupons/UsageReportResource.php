<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Coupons;

use App\Modules\Pricing\Application\Coupons\Usage\CouponUsage;
use App\Modules\Pricing\Application\Coupons\Usage\UsageReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The coupon usage report.
 *
 * @property UsageReport $resource
 */
final class UsageReportResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'total' => new UsageNumbersResource($this->resource->total),
            /** @var list<CouponUsageResource> The largest discount first. */
            'coupons' => array_map(fn (CouponUsage $usage): CouponUsageResource => new CouponUsageResource($usage), $this->resource->coupons),
        ];
    }
}
