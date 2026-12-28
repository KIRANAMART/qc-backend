<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Counts;

use App\Modules\Inventory\Application\Counts\CountLineFilters;
use App\Modules\Inventory\Domain\Enums\CountLineFilter;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Illuminate\Validation\Rule;

final class ListCountLinesRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // left: not counted yet. differences and as_expected: only after counting.
            'show' => ['sometimes', 'nullable', Rule::enum(CountLineFilter::class)],
            // Words from the brand, name or size, or the start of a SKU or barcode.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 50.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:200'],
        ];
    }

    public function filters(): CountLineFilters
    {
        return new CountLineFilters(CountLineFilter::tryFrom((string) $this->validated('show')), $this->text('search'), $this->perPage(50));
    }
}
