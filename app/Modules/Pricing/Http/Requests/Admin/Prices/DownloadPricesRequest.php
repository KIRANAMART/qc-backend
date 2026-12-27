<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Prices;

use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Pricing\Application\Files\DownloadFilters;
use App\Modules\Pricing\Http\Requests\PricingRequest;

final class DownloadPricesRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all your stores.
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            'city_id' => ['sometimes', 'nullable', 'ulid'],
            // Also everything below it.
            'category_id' => ['sometimes', 'nullable', 'ulid'],
            'brand_id' => ['sometimes', 'nullable', 'ulid'],
            // Default: all prices.
            'only' => ['sometimes', 'nullable', 'in:no_price,hand'],
        ];
    }

    public function filters(): DownloadFilters
    {
        $only = $this->validated('only');

        return new DownloadFilters($this->id('store_id'), $this->id('city_id'), new PackSizeSearch(null, $this->id('category_id'), $this->id('brand_id')), in_array($only, ['no_price', 'hand'], true) ? $only : null);
    }
}
