<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Products;

use App\Modules\Catalog\Application\Products\ProductFilters;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListProductsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Part of the name or brand, a product number, or the start of a SKU or barcode. A whole SKU or barcode comes first.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Also everything below it.
            'category_id' => ['sometimes', 'nullable', 'ulid'],
            // The id of a brand, or "none" for products without a brand.
            'brand_id' => ['sometimes', 'nullable', 'string', 'regex:/\A(?:none|[0-9A-Za-z]{26})\z/'],
            'status' => ['sometimes', 'nullable', Rule::enum(ProductStatus::class)],
            'tax_class_id' => ['sometimes', 'nullable', 'ulid'],
            // Products with an answer to this attribute.
            'attribute_id' => ['sometimes', 'nullable', 'ulid'],
            // Products with this value of a choice, or this unit.
            'attribute_value_id' => ['sometimes', 'nullable', 'ulid'],
            // Products this import made or changed.
            'import_id' => ['sometimes', 'nullable', 'ulid'],
            // Default: name (A to Z).
            'sort' => ['sometimes', Rule::in(ProductFilters::SORTS)],
            // Default: asc.
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): ProductFilters
    {
        $search = trim((string) $this->validated('search'));
        $status = $this->validated('status');

        return new ProductFilters(
            search: $search === '' ? null : $search,
            categoryId: $this->id('category_id'),
            brandId: $this->id('brand_id'),
            status: is_string($status) ? ProductStatus::from($status) : null,
            taxClassId: $this->id('tax_class_id'),
            attributeId: $this->id('attribute_id'),
            attributeValueId: $this->id('attribute_value_id'),
            importId: $this->id('import_id'),
            sort: (string) ($this->validated('sort') ?? 'name'),
            descending: $this->validated('direction') === 'desc',
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }

    private function id(string $field): ?string
    {
        $id = $this->validated($field);

        return is_string($id) ? strtolower($id) : null;
    }
}
