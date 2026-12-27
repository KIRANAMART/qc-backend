<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Coupons;

use App\Modules\Pricing\Application\Coupons\Usage\CouponUsage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One coupon in the usage report.
 *
 * @property CouponUsage $resource
 */
final class CouponUsageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'coupon' => new CouponResource($this->resource->coupon),
            'usage' => new UsageNumbersResource($this->resource->numbers),
        ];
    }
}
