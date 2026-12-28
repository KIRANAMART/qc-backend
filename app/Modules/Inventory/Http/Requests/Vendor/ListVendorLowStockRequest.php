<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Vendor;

use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Inventory\Application\VendorStock\VendorStockFilters;
use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class ListVendorLowStockRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // One of your locations. Default: all.
            'location_id' => ['sometimes', 'nullable', 'ulid'],
            // For stock in our dark stores: only this store. Default: all together.
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            // out: nothing to sell. low: some are left. Default: both.
            'status' => ['sometimes', 'nullable', 'in:out,low'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): VendorStockFilters
    {
        $status = $this->validated('status');

        return new VendorStockFilters(new ListingSearch($this->id('location_id')), $this->id('store_id'), in_array($status, ['out', 'low'], true) ? $status : null, $this->page(), $this->perPage());
    }
}
