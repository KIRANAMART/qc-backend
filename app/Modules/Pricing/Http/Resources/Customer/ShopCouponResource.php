<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Customer;

use App\Modules\Pricing\Application\Coupons\Shop\CouponAnswer;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

/**
 * A coupon, as customers see it. The app writes its text from these values.
 *
 * @property CouponAnswer $resource
 */
final class ShopCouponResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $coupon = $this->resource->coupon ?? throw new LogicException('There is no coupon to show.');

        return [
            'code' => $coupon->code,
            'type' => $coupon->type,
            /** @var int|null Flat only. */
            'amount_paise' => $coupon->amount_paise,
            /** @var int|null Percent only. */
            'percent' => $coupon->percent,
            /** @var int|null Percent only: the largest discount. */
            'max_discount_paise' => $coupon->max_discount_paise,
            // Item total before fees that it needs.
            'min_order_paise' => $coupon->discount()->neededPaise(),
            // The last second it works.
            'ends_at' => $coupon->ends_at->toIso8601String(),
            /** @var int|null Orders for each customer. Null: no limit. */
            'per_customer_limit' => $coupon->per_customer_limit,
            /** @var list<string>|null Null: all our cities. */
            'city_names' => $this->resource->cityNames,
            // True: only for some areas of these cities.
            'only_some_areas' => $coupon->scope_type === RuleScope::Store,
        ];
    }
}
