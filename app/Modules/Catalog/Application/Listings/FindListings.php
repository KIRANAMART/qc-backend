<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Products\DescribePackSizes;
use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\ListingSummary;
use App\Modules\Catalog\Domain\Enums\PriceRule;
use App\Modules\Catalog\Domain\Models\VendorListing;

final class FindListings implements FindsListings
{
    public function __construct(private readonly DescribePackSizes $packSizes) {}

    public function ofVendor(string $vendorId, array $listingIds): array
    {
        $listings = VendorListing::query()->with('variant.product.brand')->where('vendor_id', $vendorId)->whereKey($listingIds)->get();
        $details = $this->packSizes->details(array_values($listings->pluck('variant_id')->unique()->all()));

        return $listings->mapWithKeys(function (VendorListing $listing) use ($details): array {
            $packSize = $listing->variant;
            $brand = $packSize->product->brand;

            return [$listing->id => new ListingSummary(
                id: $listing->id,
                vendorId: $listing->vendor_id,
                locationId: $listing->location_id,
                productId: $packSize->product_id,
                packSizeId: $packSize->id,
                label: implode(', ', array_filter([$packSize->product->name, $packSize->label(), $details[$packSize->id] ?? null])),
                mrpPaise: $packSize->mrp_paise,
                priceRule: ($brand->price_rule ?? PriceRule::UpToMrp)->value,
                maxDiscountPercent: $brand?->max_discount_percent,
            )];
        })->all();
    }
}
