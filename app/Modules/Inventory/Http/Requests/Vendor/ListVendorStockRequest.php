<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Vendor;

use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Inventory\Application\VendorStock\VendorStockFilters;
use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class ListVendorStockRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // One of your locations. Default: all.
            'location_id' => ['sometimes', 'nullable', 'ulid'],
            // For stock in our dark stores: only this store. Default: all together.
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            // low: at or below its level. out: nothing to sell, also when marked as sold out. no_level: without a low stock level.
            'status' => ['sometimes', 'nullable', 'in:low,out,not_counted,no_level'],
            // Words from the brand, name or size, or the start of a barcode.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Also everything below it.
            'category_id' => ['sometimes', 'nullable', 'ulid'],
            // Only this product.
            'listing_id' => ['sometimes', 'nullable', 'ulid'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): VendorStockFilters
    {
        $listing = $this->id('listing_id');
        $status = $this->validated('status');

        return new VendorStockFilters(
            new ListingSearch($this->id('location_id'), $this->text('search'), $this->id('category_id'), listingIds: $listing === null ? null : [$listing]),
            $this->id('store_id'),
            in_array($status, ['low', 'out', 'not_counted', 'no_level'], true) ? $status : null,
            $this->page(),
            $this->perPage(),
        );
    }
}
