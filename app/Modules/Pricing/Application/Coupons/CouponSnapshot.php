<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Models\Coupon;

/** All values of a coupon as staff know them, for the change history and the audit log. */
final class CouponSnapshot
{
    public function __construct(private readonly CouponPlaceNames $places) {}

    /** @return array<string, mixed> */
    public function of(Coupon $coupon): array
    {
        return [
            'code' => $coupon->code,
            'type' => $coupon->type->value,
            'amount_paise' => $coupon->amount_paise,
            'percent' => $coupon->percent,
            'max_discount_paise' => $coupon->max_discount_paise,
            'min_order_paise' => $coupon->min_order_paise,
            'starts_at' => $coupon->starts_at->utc()->format(DATE_ATOM),
            'ends_at' => $coupon->ends_at->utc()->format(DATE_ATOM),
            'total_limit' => $coupon->total_limit,
            'per_customer_limit' => $coupon->per_customer_limit,
            'scope_type' => $coupon->scope_type->value,
            // With the names of that day.
            'places' => array_map(fn (array $place): array => ['id' => $place['id'], 'name' => $place['name'], 'code' => $place['code']], array_values($this->places->of($coupon->scope_type, ...$coupon->placeIds()))),
            'is_listed' => $coupon->is_listed,
            'staff_note' => $coupon->staff_note,
            'switched_off' => $coupon->switched_off_at !== null,
        ];
    }
}
