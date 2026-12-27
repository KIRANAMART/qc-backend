<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\ProductRequests;

use App\Modules\Catalog\Application\ProductRequests\ProductRequestFilters;
use App\Modules\Catalog\Domain\Enums\CatalogMatch;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListProductRequestsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all.
            'status' => ['sometimes', 'nullable', Rule::enum(ProductRequestStatus::class)],
            // Part of the product, brand or shop name, a request number (NP-000214), or the start of a barcode.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Also everything below it.
            'category_id' => ['sometimes', 'nullable', 'ulid'],
            // Is it in the catalog already?
            'match' => ['sometimes', 'nullable', Rule::enum(CatalogMatch::class)],
            // By the time it was sent. Default: asc (longest waiting first) with status waiting, else desc.
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): ProductRequestFilters
    {
        $search = trim((string) $this->validated('search'));
        $category = $this->validated('category_id');
        $direction = $this->validated('direction');

        return new ProductRequestFilters(
            status: ProductRequestStatus::tryFrom((string) $this->validated('status')),
            search: $search === '' ? null : $search,
            categoryId: is_string($category) ? strtolower($category) : null,
            match: CatalogMatch::tryFrom((string) $this->validated('match')),
            newestFirst: $direction === null ? null : $direction === 'desc',
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }
}
