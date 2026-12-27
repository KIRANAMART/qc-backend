<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Vendor;

use App\Modules\Pricing\Http\Requests\PricingRequest;

final class SaveVendorPricesRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'prices' => ['required', 'list', 'max:100'],
            'prices.*.listing_id' => ['required', 'ulid', 'distinct:ignore_case'],
            // Your selling price with GST.
            'prices.*.price_paise' => $this->moneyRule(),
            // Of the price as you loaded it, 0 for none. Leave it out to save anyway.
            'prices.*.version' => ['sometimes', 'nullable', 'integer', 'min:0'],
            // true = yes, changes of more than 50% are right.
            'confirm_unusual' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['prices.max' => 'Save up to 100 prices at once.', 'prices.*.price_paise.*' => 'Enter an amount above 0, like 36.00.', 'prices.*.listing_id.distinct' => 'This product is in the list twice.'];
    }

    /** @return array<string, array{price: int, version: int|null}> by listing id */
    public function prices(): array
    {
        $prices = [];
        foreach ((array) $this->validated('prices') as $row) {
            $prices[strtolower((string) $row['listing_id'])] = ['price' => (int) $row['price_paise'], 'version' => isset($row['version']) ? (int) $row['version'] : null];
        }

        return $prices;
    }
}
