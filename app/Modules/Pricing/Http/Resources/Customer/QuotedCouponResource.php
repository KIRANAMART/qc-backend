<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Customer;

use App\Modules\Pricing\Contracts\Quotes\QuotedCoupon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The coupon on a bill.
 *
 * @property QuotedCoupon $resource
 */
final class QuotedCouponResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $problem = $this->resource->problem;

        return [
            // Without spaces, in capitals.
            'code' => $this->resource->code,
            'works' => $problem === null,
            'discount_paise' => $this->resource->discountPaise,
            /** @var CouponProblemResource|null Null when it works. Keep the coupon in the cart only for COUPON_MIN_ORDER. */
            'problem' => $problem === null ? null : new CouponProblemResource($problem),
        ];
    }
}
