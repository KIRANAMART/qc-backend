<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Vendor;

use App\Modules\Inventory\Application\StockFiles\StockDownloadFilters;
use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class DownloadVendorStockRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // One of your locations.
            'location_id' => ['required', 'ulid'],
            // Also everything below it.
            'category_id' => ['sometimes', 'nullable', 'ulid'],
            // low: at or below the level, or nothing to sell. not_counted: without a number. Default: all.
            'only' => ['sometimes', 'nullable', 'in:low,not_counted'],
        ];
    }

    public function filters(): StockDownloadFilters
    {
        $only = $this->validated('only');

        return new StockDownloadFilters((string) $this->id('location_id'), $this->id('category_id'), in_array($only, ['low', 'not_counted'], true) ? $only : null);
    }
}
