<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Customer;

use App\Modules\Pricing\Contracts\Quotes\Bill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Bill $resource
 */
final class BillResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $bill = $this->resource;

        return [
            // Before the coupon and without fees.
            'item_total_paise' => $bill->itemTotalPaise,
            // Strike it when it is higher than the item total.
            'mrp_total_paise' => $bill->mrpTotalPaise,
            'coupon_discount_paise' => $bill->couponDiscountPaise,
            // 0 = free.
            'delivery_fee_paise' => $bill->deliveryFeePaise,
            // 0 = leave the line out.
            'small_cart_fee_paise' => $bill->smallCartFeePaise,
            // 0 = leave the line out.
            'handling_fee_paise' => $bill->handlingFeePaise,
            'to_pay_paise' => $bill->toPayPaise,
            // Off MRP and with the coupon. Free delivery is not counted.
            'saving_paise' => $bill->savingPaise,
            /** @var int|null "Add ₹x more for free delivery". 0 = it is free, null = never free here. */
            'free_delivery_missing_paise' => $bill->freeDeliveryMissingPaise,
            // "With ₹x more the small cart fee goes away". 0 = there is none.
            'small_cart_missing_paise' => $bill->smallCartMissingPaise,
        ];
    }
}
