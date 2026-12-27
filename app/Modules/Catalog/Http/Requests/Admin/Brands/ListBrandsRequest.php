<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Brands;

use App\Modules\Catalog\Application\Brands\BrandFilters;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListBrandsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Part of the name.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'nullable', Rule::enum(CatalogStatus::class)],
            'registered' => ['sometimes', 'nullable', Rule::in(['yes', 'no'])],
            // Default: name (A to Z).
            'sort' => ['sometimes', Rule::in(BrandFilters::SORTS)],
            // Default: asc.
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): BrandFilters
    {
        $search = trim((string) $this->validated('search'));
        $status = $this->validated('status');
        $registered = $this->validated('registered');

        return new BrandFilters(
            search: $search === '' ? null : $search,
            status: is_string($status) ? CatalogStatus::from($status) : null,
            registered: is_string($registered) ? $registered === 'yes' : null,
            sort: (string) ($this->validated('sort') ?? 'name'),
            descending: $this->validated('direction') === 'desc',
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }
}
