<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Customer;

use App\Modules\Catalog\Application\Shop\PriceStep;
use App\Modules\Catalog\Application\Shop\ShopFilters;
use App\Modules\Catalog\Application\Shop\ShopSort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BrowseCategoryRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: recommended. Sold out products are last in every order.
            'sort' => ['sometimes', Rule::enum(ShopSort::class)],
            // 1 = only products with 5% off or more.
            'offer' => ['sometimes', 'boolean'],
            // 1 = only products delivered from our store.
            'our_store' => ['sometimes', 'boolean'],
            // Values of meta.details.filters. Several in one filter mean "or".
            'food_type' => ['sometimes', 'array', 'list', 'max:10'],
            'food_type.*' => ['string', 'max:40'],
            'brand' => ['sometimes', 'array', 'list', 'max:50'],
            'brand.*' => ['string', 'ulid'],
            'price' => ['sometimes', 'array', 'list', 'max:10'],
            'price.*' => ['string', 'regex:'.PriceStep::PATTERN],
            'country' => ['sometimes', 'array', 'list', 'max:70'],
            'country.*' => ['string', 'max:40'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
            // Default: 24.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:48'],
        ];
    }

    public function filters(): ShopFilters
    {
        return new ShopFilters(
            offer: $this->boolean('offer'),
            ourStore: $this->boolean('our_store'),
            foodTypes: $this->texts('food_type'),
            brandIds: array_map(strtolower(...), $this->texts('brand')),
            prices: array_map(PriceStep::fromText(...), $this->texts('price')),
            countries: $this->texts('country'),
        );
    }

    public function sort(): ShopSort
    {
        return ShopSort::from((string) ($this->validated('sort') ?? ShopSort::Recommended->value));
    }

    public function page(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? 24);
    }

    /** @return list<string> */
    private function texts(string $field): array
    {
        /** @var list<string> $values */
        $values = $this->validated($field) ?? [];

        return $values;
    }
}
