<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Customer;

use App\Modules\Pricing\Contracts\Coupons\CouponProblem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Why a coupon does not work. Pick the text by code; only the values of that code are filled.
 *
 * @property CouponProblem $resource
 */
final class CouponProblemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->resource->code,
            /** @var string|null COUPON_NOT_STARTED */
            'starts_at' => $this->resource->startsAt?->format(DATE_ATOM),
            /** @var string|null COUPON_EXPIRED: the last second it worked */
            'ends_at' => $this->resource->endsAt?->format(DATE_ATOM),
            // COUPON_USED_UP: orders in total. COUPON_ALREADY_USED: orders of each customer.
            'limit' => $this->resource->limit,
            // COUPON_MIN_ORDER
            'min_order_paise' => $this->resource->minOrderPaise,
            // COUPON_MIN_ORDER: how much more the cart needs
            'missing_paise' => $this->resource->missingPaise,
        ];
    }
}
