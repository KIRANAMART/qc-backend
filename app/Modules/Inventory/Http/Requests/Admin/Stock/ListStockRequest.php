<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Stock;

use App\Modules\Inventory\Application\Stock\StockFilters;
use App\Modules\Inventory\Domain\Enums\StockFilter;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Illuminate\Validation\Rule;

final class ListStockRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // One store at a time. Names: GET /admin/v1/stores.
            'store_id' => ['required', 'ulid'],
            // low: at or below the reorder level. out: nothing left to sell. no_level: without a reorder level.
            'status' => ['sometimes', 'nullable', Rule::enum(StockFilter::class)],
            // Words from the brand, name or size, or the start of a SKU or barcode.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Also everything below it.
            'category_id' => ['sometimes', 'nullable', 'ulid'],
            'brand_id' => ['sometimes', 'nullable', 'ulid'],
            // name: A to Z. available: the least first. changed: the last changed first.
            'sort' => ['sometimes', 'in:name,available,changed'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): StockFilters
    {
        $sort = $this->validated('sort');

        return new StockFilters(
            storeId: (string) $this->id('store_id'),
            packSizes: $this->packSizeSearch(activeOnly: false),
            status: StockFilter::tryFrom((string) $this->validated('status')),
            sort: in_array($sort, ['available', 'changed'], true) ? $sort : 'name',
            page: $this->page(),
            perPage: $this->perPage(),
        );
    }
}
