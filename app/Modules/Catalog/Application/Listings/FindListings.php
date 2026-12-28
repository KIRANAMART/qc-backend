<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\PackSizes\FindPackSizes;
use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Catalog\Contracts\Listings\ListingState;
use App\Modules\Catalog\Contracts\Listings\ListingSummary;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Rows;

final class FindListings implements FindsListings
{
    public function __construct(
        private readonly FindPackSizes $packSizes,
        private readonly LoadCategoryTree $tree,
        private readonly ListingQuery $listings,
    ) {}

    public function ofVendor(string $vendorId, array $listingIds): array
    {
        return $this->summaries(VendorListing::query()->where('vendor_id', $vendorId)->whereKey($listingIds));
    }

    public function lockOfVendor(string $vendorId, array $listingIds): array
    {
        return $this->summaries(VendorListing::query()->where('vendor_id', $vendorId)->whereKey($listingIds)->orderBy('id')->lockForUpdate());
    }

    public function ofPackSizes(array $packSizeIds): array
    {
        return $this->summaries(VendorListing::query()->whereIn('variant_id', $packSizeIds));
    }

    public function search(VendorShop $shop, ListingSearch $search): array
    {
        return array_values($this->rows($shop, $search)->pluck('id')->map(fn (mixed $id): string => (string) $id)->all());
    }

    public function states(VendorShop $shop, ListingSearch $search): array
    {
        $states = [];
        foreach ($this->rows($shop, $search)->get(['id', 'location_id', 'product_id', 'variant_id', 'price_set_at', 'paused_at', 'stopped_because']) as $row) {
            $states[$row->id] = new ListingState($row->id, $row->location_id, $row->product_id, $row->variant_id, $row->price_set_at !== null, $row->paused_at !== null, $row->stopped_because);
        }

        return $states;
    }

    private function rows(VendorShop $shop, ListingSearch $search): Rows
    {
        $tree = ($this->tree)();

        return $this->listings->ofShop($shop, $tree)
            ->when($search->listingIds !== null, fn (Rows $query) => $query->whereIn('id', $search->listingIds))
            ->when($search->locationId !== null, fn (Rows $query) => $query->where('location_id', $search->locationId))
            ->when($search->packSizeId !== null, fn (Rows $query) => $query->where('variant_id', $search->packSizeId))
            ->when($search->categoryId !== null, fn (Rows $query) => $query->whereIn('category_id', $tree->idsBelow((string) $search->categoryId)))
            ->when($search->words !== null, fn (Rows $query) => ListListings::search($query, (string) $search->words))
            ->orderBy('sort_name')->orderBy('product_id')->orderBy('position')->orderBy('id');
    }

    /**
     * @param  Builder<VendorListing>  $query
     * @return array<string, ListingSummary>
     */
    private function summaries(Builder $query): array
    {
        $listings = $query->with('variant.product.brand')->get();
        $variants = array_values($listings->map(fn (VendorListing $listing): ProductVariant => $listing->variant)->unique('id')->all());
        $sizes = $this->packSizes->of($variants);

        return $listings->mapWithKeys(function (VendorListing $listing) use ($sizes): array {
            $size = $sizes[$listing->variant_id];

            return [$listing->id => new ListingSummary(
                id: $listing->id,
                vendorId: $listing->vendor_id,
                locationId: $listing->location_id,
                productId: $size->productId,
                packSizeId: $size->id,
                label: $size->label(),
                mrpPaise: $size->mrpPaise,
                priceRule: $size->priceRule,
                maxDiscountPercent: $size->maxDiscountPercent,
                packSize: $size,
            )];
        })->all();
    }
}
