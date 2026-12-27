<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Exports;

use App\Modules\Catalog\Application\Exports\ExportFilters;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The choices of the export form, for the count and for the export itself. Without any: the whole catalog. */
final class ExportRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Also everything below it.
            'category_id' => ['sometimes', 'nullable', 'ulid'],
            'brand_id' => ['sometimes', 'nullable', 'ulid'],
            'status' => ['sometimes', 'nullable', Rule::enum(ProductStatus::class)],
            // prices: only what a price update needs. Default: all.
            'columns' => ['sometimes', Rule::in(['all', 'prices'])],
        ];
    }

    public function filters(): ExportFilters
    {
        $id = fn (string $field): ?string => is_string($this->validated($field)) ? strtolower((string) $this->validated($field)) : null;

        return new ExportFilters($id('category_id'), $id('brand_id'), ProductStatus::tryFrom((string) $this->validated('status')), $this->validated('columns') === 'prices');
    }
}
