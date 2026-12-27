<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Coupons;

use App\Modules\Pricing\Application\Coupons\Usage\UsageNumbers;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What coupons cost.
 *
 * @property UsageNumbers $resource
 */
final class UsageNumbersResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            // Orders with a coupon, without cancelled ones. The amounts are of these.
            'orders' => $this->resource->orders,
            'discount_paise' => $this->resource->discountPaise,
            // With GST, before the coupon and without fees.
            'item_total_paise' => $this->resource->itemTotalPaise,
            /** @var int|null Item total of one order, in whole rupees. Null without orders. */
            'average_item_total_paise' => $this->resource->averageItemTotalPaise(),
            // Orders that were cancelled.
            'given_back' => $this->resource->givenBack,
        ];
    }
}
