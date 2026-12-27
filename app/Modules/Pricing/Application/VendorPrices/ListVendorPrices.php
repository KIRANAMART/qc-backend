<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Catalog\Contracts\Listings\ListingSummary;
use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use App\Modules\Pricing\Domain\Models\VendorPrice;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /vendor/v1/pricing/prices: what the vendor sells, with or without a price. */
final class ListVendorPrices
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly FindsListings $listings,
        private readonly FindsPackSizes $packSizes,
        private readonly VendorPriceLimits $limits,
    ) {}

    public function __invoke(ListingSearch $search, ?string $listingId, bool $onlyWithoutPrice, int $page, int $perPage): VendorPricePage
    {
        $shop = $this->vendor->shop();
        $ids = $this->listings->search($shop, $search);
        if ($listingId !== null) {
            $ids = array_values(array_intersect($ids, [$listingId]));
        }
        $priced = VendorPrice::query()->where('vendor_id', $shop->id)->pluck('id', 'listing_id');
        $without = array_values(array_filter($ids, fn (string $id): bool => ! $priced->has($id)));
        $shown = $onlyWithoutPrice ? $without : $ids;
        $onPage = array_slice($shown, ($page - 1) * $perPage, $perPage);

        return new VendorPricePage(
            new LengthAwarePaginator($this->views($shop->id, $onPage), count($shown), $perPage, $page),
            ['all' => count($ids), 'no_price' => count($without)],
        );
    }

    /**
     * @param  list<string>  $ids
     * @return list<ListingPriceView>
     */
    private function views(string $vendorId, array $ids): array
    {
        $listings = $this->listings->ofVendor($vendorId, $ids);
        $rows = VendorPrice::query()->whereIn('listing_id', $ids)->get()->keyBy('listing_id');
        $packSizeIds = array_values(array_unique(array_map(fn (ListingSummary $listing): string => $listing->packSizeId, $listings)));
        $pictures = $this->packSizes->pictures($packSizeIds);
        // The newest request of each pack size.
        $requests = MrpRequest::query()->where('vendor_id', $vendorId)->whereIn('pack_size_id', $packSizeIds)->orderBy('number')->get()->keyBy('pack_size_id');
        $views = [];
        foreach ($ids as $id) {
            $listing = $listings[$id] ?? null;
            if ($listing !== null) {
                $views[] = new ListingPriceView($listing, $rows->get($id), $this->limits->lowest($listing->packSize), $pictures[$listing->packSizeId] ?? null, $requests->get($listing->packSizeId));
            }
        }

        return $views;
    }
}
