<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Prices;

use App\Modules\Pricing\Http\Requests\PricingRequest;

final class SellNewPacksOnlyRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['store_ids' => ['required', 'list', 'max:200'], 'store_ids.*' => ['required', 'ulid']];
    }

    /** @return list<string> */
    public function storeIds(): array
    {
        return $this->ids('store_ids');
    }
}
