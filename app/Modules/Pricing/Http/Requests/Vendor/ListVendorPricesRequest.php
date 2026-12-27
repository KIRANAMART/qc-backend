<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Vendor;

use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Pricing\Http\Requests\PricingRequest;

final class ListVendorPricesRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all locations.
            'location_id' => ['sometimes', 'nullable', 'ulid'],
            'status' => ['sometimes', 'nullable', 'in:no_price'],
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

    public function search(): ListingSearch
    {
        return new ListingSearch($this->id('location_id'), $this->text('search'), $this->id('category_id'));
    }

    public function listingId(): ?string
    {
        return $this->id('listing_id');
    }
}
