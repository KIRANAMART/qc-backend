<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Coupons;

use App\Modules\Pricing\Application\Coupons\Usage\CouponUseView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An order that used a coupon. The customer is shortened and masked.
 *
 * @property CouponUseView $resource
 */
final class CouponUseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $use = $this->resource->use;

        return [
            'order_id' => $use->order_id,
            'order_number' => $use->order_number,
            'placed_at' => $use->placed_at->toIso8601String(),
            // given_back: the order was cancelled.
            'status' => $use->status,
            'customer_id' => $use->customer_id,
            /** @var string|null "Neha G." Null: no name yet. */
            'customer_name' => self::shortName($this->resource->customer?->name),
            /** @var string|null "98••••••41" */
            'customer_phone' => self::maskedPhone($this->resource->customer?->phone),
            /** @var string|null Null: only vendors delivered there. */
            'store_name' => $this->resource->store?->name,
            /** @var string|null */
            'store_code' => $this->resource->store?->code,
            /** @var string|null */
            'city_name' => $this->resource->cityName,
            'item_total_paise' => $use->item_total_paise,
            'discount_paise' => $use->discount_paise,
        ];
    }

    private static function shortName(?string $name): ?string
    {
        $words = preg_split('/\s+/u', trim((string) $name), flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return match (count($words)) {
            0 => null,
            1 => $words[0],
            default => $words[0].' '.mb_substr($words[count($words) - 1], 0, 1).'.',
        };
    }

    private static function maskedPhone(?string $phone): ?string
    {
        return $phone === null ? null : substr($phone, -10, 2).'••••••'.substr($phone, -2);
    }
}
