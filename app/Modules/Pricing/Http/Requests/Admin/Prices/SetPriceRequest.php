<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Prices;

use App\Modules\Pricing\Application\Prices\TypedPrice;
use App\Modules\Pricing\Http\Requests\PricingRequest;

final class SetPriceRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // The store that is open on the screen.
            'store_id' => ['required', 'ulid'],
            // Of the price in this store as you loaded it; 0 when it had none.
            'version' => ['required', 'integer', 'min:0'],
            // Other stores that get the same.
            'also_store_ids' => ['sometimes', 'list', 'max:200'],
            'also_store_ids.*' => ['required', 'ulid'],
            // Selling price with GST. Leave it out to change only the buying cost.
            'price_paise' => $this->moneyRule('required_without:cost_paise'),
            // With GST, staff only. Leave it out to keep it, null to forget it.
            'cost_paise' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100000000'],
            // Shown in the price history.
            'note' => ['sometimes', 'nullable', 'string', 'max:200'],
            // true = yes, a change of more than 50% is right.
            'confirm_unusual' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['price_paise.*' => 'Enter an amount above 0, like 28.00.', 'cost_paise.*' => 'Enter an amount above 0, like 28.00.'];
    }

    public function typed(): TypedPrice
    {
        $price = $this->validated('price_paise');
        $cost = $this->validated('cost_paise');

        return new TypedPrice(
            storeId: (string) $this->id('store_id'),
            version: (int) $this->validated('version'),
            alsoStoreIds: $this->ids('also_store_ids'),
            pricePaise: $price === null ? null : (int) $price,
            hasCost: $this->has('cost_paise'),
            costPaise: $cost === null ? null : (int) $cost,
            note: $this->text('note'),
            confirmUnusual: $this->boolean('confirm_unusual'),
        );
    }
}
