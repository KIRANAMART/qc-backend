<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin;

use App\Modules\Inventory\Application\LowStock\LowStockFilters;
use App\Modules\Inventory\Domain\Enums\LowStockStatus;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Illuminate\Validation\Rule;

final class ListLowStockRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all stores you look after.
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            'city_id' => ['sometimes', 'nullable', 'ulid'],
            // enough_ordered: what is on order brings it above the level.
            'status' => ['sometimes', 'nullable', Rule::enum(LowStockStatus::class)],
            // Words from the brand, name or size, or the start of a SKU or barcode.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Also everything below it.
            'category_id' => ['sometimes', 'nullable', 'ulid'],
            'brand_id' => ['sometimes', 'nullable', 'ulid'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): LowStockFilters
    {
        return new LowStockFilters($this->packSizeSearch(activeOnly: true), $this->id('store_id'), $this->id('city_id'),
            LowStockStatus::tryFrom((string) $this->validated('status')), $this->page(), $this->perPage());
    }
}
