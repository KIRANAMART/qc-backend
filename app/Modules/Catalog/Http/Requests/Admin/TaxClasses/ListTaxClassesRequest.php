<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\TaxClasses;

use App\Modules\Catalog\Application\TaxClasses\TaxClassFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListTaxClassesRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Part of the name, or the start of the HSN code.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'gst_rate' => ['sometimes', 'nullable', 'numeric', 'between:0,100'],
            // Default: name (A to Z).
            'sort' => ['sometimes', Rule::in(TaxClassFilters::SORTS)],
            // Default: asc.
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): TaxClassFilters
    {
        $search = trim((string) $this->validated('search'));
        $rate = $this->validated('gst_rate');

        return new TaxClassFilters(
            search: $search === '' ? null : $search,
            gstRate: $rate === null ? null : (float) $rate,
            sort: (string) ($this->validated('sort') ?? 'name'),
            descending: $this->validated('direction') === 'desc',
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }
}
