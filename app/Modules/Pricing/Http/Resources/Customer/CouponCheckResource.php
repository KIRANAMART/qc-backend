<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Customer;

use App\Modules\Pricing\Application\Coupons\Shop\CouponAnswer;
use App\Modules\Pricing\Contracts\Coupons\CouponProblemCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The answer to a coupon code.
 *
 * @property CouponAnswer $resource
 */
final class CouponCheckResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $problem = $this->resource->problem;
        // About any other coupon the customer only learns what the text of its problem needs.
        $mayShow = $problem === null || $problem->code === CouponProblemCode::MinOrder;

        return [
            // Without spaces, in capitals.
            'code' => $this->resource->code,
            'works' => $problem === null,
            'saving_paise' => $this->resource->savingPaise,
            /** @var CouponProblemResource|null Null when it works. */
            'problem' => $problem === null ? null : new CouponProblemResource($problem),
            /** @var ShopCouponResource|null Only when it works, or when just the minimum is missing. */
            'coupon' => $mayShow ? new ShopCouponResource($this->resource) : null,
        ];
    }
}
