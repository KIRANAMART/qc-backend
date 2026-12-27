<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Prices;

use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Pricing\Application\Prices\StorePriceFilters;
use App\Modules\Pricing\Domain\Enums\PriceListStatus;
use App\Modules\Pricing\Http\Requests\PricingRequest;
use Illuminate\Validation\Rule;

final class ListPricesRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // One store at a time. Names: GET /admin/v1/stores.
            'store_id' => ['required', 'ulid'],
            'status' => ['sometimes', 'nullable', Rule::enum(PriceListStatus::class)],
            // Words from the brand, name or size, or the start of a SKU or barcode.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Also everything below it.
            'category_id' => ['sometimes', 'nullable', 'ulid'],
            'brand_id' => ['sometimes', 'nullable', 'ulid'],
            // Prices that this rule sets.
            'rule_id' => ['sometimes', 'nullable', 'ulid'],
            // name: A to Z. changed: last changed first.
            'sort' => ['sometimes', 'in:name,changed'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): StorePriceFilters
    {
        return new StorePriceFilters(
            storeId: (string) $this->id('store_id'),
            packSizes: new PackSizeSearch($this->text('search'), $this->id('category_id'), $this->id('brand_id')),
            status: PriceListStatus::tryFrom((string) $this->validated('status')),
            ruleId: $this->id('rule_id'),
            sort: $this->validated('sort') === 'changed' ? 'changed' : 'name',
            page: (int) ($this->validated('page') ?? 1),
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }
}
