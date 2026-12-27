<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Coupons;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The values of a coupon before or after a change.
 *
 * @property array<string, mixed> $resource see CouponSnapshot
 */
final class CouponValuesResource extends JsonResource
{
    /**
     * @return array{code: string, type: 'flat'|'percent', amount_paise: int|null, percent: int|null, max_discount_paise: int|null, min_order_paise: int, starts_at: string, ends_at: string, total_limit: int|null, per_customer_limit: int|null, scope_type: 'all'|'city'|'store', places: list<array{id: string, name: string, code: string}>, is_listed: bool, staff_note: string|null, switched_off: bool}
     */
    public function toArray(Request $request): array
    {
        /** @var array{code: string, type: 'flat'|'percent', amount_paise: int|null, percent: int|null, max_discount_paise: int|null, min_order_paise: int, starts_at: string, ends_at: string, total_limit: int|null, per_customer_limit: int|null, scope_type: 'all'|'city'|'store', places: list<array{id: string, name: string, code: string}>, is_listed: bool, staff_note: string|null, switched_off: bool} $values */
        $values = $this->resource;

        return $values;
    }
}
