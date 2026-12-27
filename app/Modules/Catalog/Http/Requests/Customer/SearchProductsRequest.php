<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Customer;

use App\Modules\Catalog\Application\Search\SearchSort;
use App\Modules\Catalog\Application\Shop\PriceStep;
use App\Modules\Catalog\Application\Shop\ShopFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SearchProductsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // The words, at least 2 letters or digits. A size in them ("atta 10 kg") picks the size on the card.
            'q' => ['required', 'string', 'max:'.SearchTextRule::MAX, new SearchTextRule],
            // Default: best_match. Sold out products are last in every order.
            'sort' => ['sometimes', Rule::enum(SearchSort::class)],
            // 1 = only products with 5% off or more.
            'offer' => ['sometimes', 'boolean'],
            // 1 = only products delivered from our store.
            'our_store' => ['sometimes', 'boolean'],
            // Slugs of meta.details.filters.category.
            'category' => ['sometimes', 'array', 'list', 'max:50'],
            'category.*' => ['string', 'max:80'],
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

    public function text(): string
    {
        return (string) $this->validated('q');
    }

    /** @return list<string> slugs */
    public function categories(): array
    {
        return $this->texts('category');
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

    public function sort(): SearchSort
    {
        return SearchSort::from((string) ($this->validated('sort') ?? SearchSort::BestMatch->value));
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
