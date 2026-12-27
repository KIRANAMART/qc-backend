<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Coupons;

use App\Modules\Pricing\Application\Coupons\CouponView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A coupon, for staff.
 *
 * @property CouponView $resource
 */
final class CouponResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $coupon = $this->resource->coupon;

        return [
            'id' => $coupon->id,
            'code' => $coupon->code,
            // Worked out from the dates, the uses and the switch at this moment.
            'status' => $this->resource->status,
            'type' => $coupon->type,
            /** @var int|null Flat only. */
            'amount_paise' => $coupon->amount_paise,
            /** @var int|null Percent only. */
            'percent' => $coupon->percent,
            /** @var int|null Percent only: the largest discount for one order. */
            'max_discount_paise' => $coupon->max_discount_paise,
            // Item total with GST, before the coupon and without fees.
            'min_order_paise' => $coupon->min_order_paise,
            'starts_at' => $coupon->starts_at->toIso8601String(),
            // The last second it works.
            'ends_at' => $coupon->ends_at->toIso8601String(),
            /** @var int|null Orders of all customers together. Null: no limit. */
            'total_limit' => $coupon->total_limit,
            /** @var int|null Null: no limit. */
            'per_customer_limit' => $coupon->per_customer_limit,
            // Orders placed with it in all cities, without cancelled ones.
            'used_count' => $coupon->used_count,
            'scope_type' => $coupon->scope_type,
            /** @var list<array{id: string, name: string, code: string}> Cities or stores. Empty: all cities. */
            'places' => array_map(fn (array $place): array => ['id' => $place['id'], 'name' => $place['name'], 'code' => $place['code']], $this->resource->places),
            // False: only for people who know the code.
            'is_listed' => $coupon->is_listed,
            /** @var string|null */
            'staff_note' => $coupon->staff_note,
            // True once a customer used it: code, discount, minimum and start can't change, and it can't be deleted.
            'offer_locked' => $coupon->first_used_at !== null,
            // False when it also works in places you don't look after.
            'can_change' => $this->resource->mayChange,
            /** @var int|null Of all orders that count, in all cities. Only when you ask for one coupon. */
            'discount_given_paise' => $this->resource->discountGivenPaise,
            /** @var string|null */
            'changed_by_name' => $coupon->updated_by_name,
            'changed_at' => $coupon->updated_at->toIso8601String(),
            'version' => $coupon->version,
        ];
    }
}
