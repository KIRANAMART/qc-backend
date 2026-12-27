<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Vendor\Products;

use App\Modules\Catalog\Application\VendorCatalog\CatalogFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BrowseCatalogRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Words from the brand, name or size, or the start of a barcode.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Also everything below it.
            'category_id' => ['sometimes', 'nullable', 'ulid'],
            'brand_id' => ['sometimes', 'nullable', 'ulid'],
            // not_added = no size of it is in your products; added = at least one is. Default: all.
            'show' => ['sometimes', Rule::in(['all', 'not_added', 'added'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): CatalogFilters
    {
        $search = trim((string) $this->validated('search'));

        return new CatalogFilters(
            search: $search === '' ? null : $search,
            categoryId: $this->id('category_id'),
            brandId: $this->id('brand_id'),
            added: match ($this->validated('show')) {
                'added' => true,
                'not_added' => false,
                default => null,
            },
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }

    private function id(string $field): ?string
    {
        $id = $this->validated($field);

        return is_string($id) ? strtolower($id) : null;
    }
}
