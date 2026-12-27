<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Media\SummarizeImages;
use App\Modules\Catalog\Application\Products\DescribePackSizes;
use App\Modules\Catalog\Contracts\Listings\FindsListingPrices;
use App\Modules\Catalog\Contracts\Listings\FindsListingStock;
use App\Modules\Catalog\Domain\Enums\ListingStatus;
use App\Modules\Catalog\Domain\Enums\ListingStop;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Adds status, price, stock and texts to listings, with one lookup each for the whole page. */
final class DescribeListings
{
    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly ListingQuery $listings,
        private readonly DescribePackSizes $packSizes,
        private readonly SummarizeImages $images,
        private readonly FindsListingPrices $prices,
        private readonly FindsListingStock $stock,
    ) {}

    /** @throws ModelNotFoundException<VendorListing> when it is gone, or from another way of delivery */
    public function one(VendorShop $shop, string $id): ListingRow
    {
        return $this->many($shop, [$id])[0] ?? throw (new ModelNotFoundException)->setModel(VendorListing::class, [$id]);
    }

    /**
     * @param  list<string>  $ids
     * @return list<ListingRow> in the same order; unknown ones are left out
     */
    public function many(VendorShop $shop, array $ids, ?CategoryTree $tree = null): array
    {
        if ($ids === []) {
            return [];
        }

        $statuses = $this->listings->ofShop($shop, $tree ?? ($this->tree)())->whereIn('id', $ids)
            ->get(['id', 'status', 'stopped_because'])->keyBy('id');
        /** @var Collection<int, VendorListing> $listings */
        $listings = VendorListing::query()->with(['variant.product' => ['brand', 'images.image']])->findMany($statuses->keys());
        $byId = $listings->keyBy('id');
        $details = $this->packSizes->details(array_values($listings->pluck('variant_id')->unique()->all()));
        $prices = $this->prices->of(array_values($listings->modelKeys()));
        $stock = $this->stock->of(array_values($listings->modelKeys()));
        $alsoAt = $this->alsoAt($shop, $listings);

        $rows = [];
        foreach ($ids as $id) {
            $listing = $byId->get($id);
            if ($listing === null) {
                continue;
            }
            $product = $listing->variant->product;
            $main = ($product->images->firstWhere('variant_id', $listing->variant_id) ?? $product->images->firstWhere('variant_id', null) ?? $product->images->first())?->image;
            $rows[] = new ListingRow(
                listing: $listing,
                product: $product,
                status: ListingStatus::from((string) $statuses[$id]->status),
                stoppedBecause: ListingStop::tryFrom((string) $statuses[$id]->stopped_because),
                detail: $details[$listing->variant_id] ?? null,
                image: $main === null ? null : $this->images->one($main),
                pricePaise: $prices[$id] ?? null,
                stock: $stock[$id] ?? null,
                alsoAt: array_values(array_filter($alsoAt[$listing->variant_id] ?? [], fn (array $other): bool => $other['listing_id'] !== $id)),
            );
        }

        return $rows;
    }

    /**
     * @param  Collection<int, VendorListing>  $listings
     * @return array<string, list<array{listing_id: string, location_id: string}>> pack size id => listings
     */
    private function alsoAt(VendorShop $shop, Collection $listings): array
    {
        $rows = [];
        foreach (VendorListing::query()->where('vendor_id', $shop->id)->whereNotNull('location_id')
            ->whereIn('variant_id', $listings->whereNotNull('location_id')->pluck('variant_id'))
            ->orderBy('id')->get(['id', 'variant_id', 'location_id']) as $other) {
            $rows[$other->variant_id][] = ['listing_id' => $other->id, 'location_id' => (string) $other->location_id];
        }

        return $rows;
    }
}
