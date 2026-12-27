<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Customer;

use App\Modules\Pricing\Http\Requests\PricingRequest;

final class ListShopPricesRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pack_size_ids' => ['required', 'list', 'max:'.config('pricing.quotes.max_prices')],
            'pack_size_ids.*' => ['required', 'ulid'],
        ];
    }

    /** @return list<string> */
    public function packSizeIds(): array
    {
        return $this->ids('pack_size_ids');
    }
}
