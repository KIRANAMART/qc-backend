<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Customer;

use App\Modules\Pricing\Http\Requests\PricingRequest;

class ListCartCouponsRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Selling prices with GST x quantity, before a coupon and without fees. 0 for an empty cart.
            'item_total_paise' => ['required', 'integer', 'min:0', 'max:100000000'],
        ];
    }

    public function itemTotalPaise(): int
    {
        return (int) $this->validated('item_total_paise');
    }
}
