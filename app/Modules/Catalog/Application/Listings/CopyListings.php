<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Products\ProductErrors;
use App\Modules\Catalog\Domain\Enums\ListingStop;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Contracts\VendorShop;

/** POST /vendor/v1/catalog/listings/copy: sell the same pack sizes at other locations of the vendor. */
final class CopyListings
{
    public function __construct(
        private readonly VendorTransaction $transaction,
        private readonly CheckPickedLocations $locations,
        private readonly ListingQuery $listings,
        private readonly LoadCategoryTree $tree,
        private readonly SaveListings $save,
        private readonly CurrentVendorUser $user,
        private readonly ListingAudit $audit,
    ) {}

    /**
     * @param  list<string>  $ids
     * @param  list<string>  $locationIds
     */
    public function __invoke(VendorShop $shop, array $ids, array $locationIds): CopiedListings
    {
        if (! $shop->usesOwnLocations) {
            throw ListingException::noLocations();
        }

        return $this->transaction->run($shop->id, function () use ($shop, $ids, $locationIds): CopiedListings {
            $errors = new ProductErrors;
            $places = ($this->locations)($shop, $locationIds, $errors);
            $errors->throwIfAny();

            $found = $this->listings->ofShop($shop, ($this->tree)())->whereIn('id', $ids)->get(['id', 'variant_id', 'stopped_because'])->keyBy('id');
            $failed = $sources = $wanted = [];
            foreach (array_values(array_unique($ids)) as $id) {
                $listing = $found->get($id);
                if ($listing === null || $listing->stopped_because !== null) {
                    $failed[$id] = $listing === null ? ListingException::notFound() : ListingException::stopped(ListingStop::from((string) $listing->stopped_because));

                    continue;
                }
                $sources[(string) $listing->variant_id] ??= $id;
                foreach ($places as $locationId) {
                    $wanted[] = ['variant_id' => (string) $listing->variant_id, 'location_id' => $locationId];
                }
            }

            $saved = ($this->save)($shop->id, $wanted, $this->user->id(), $this->user->name(), max: (int) config('catalog.vendors.max_listings'));
            $added = array_map(fn (VendorListing $listing): array => ['listing_id' => $listing->id, 'copied_from' => $sources[$listing->variant_id]], $saved->added);
            foreach ($saved->added as $listing) {
                $this->audit->listing('added', $shop, $listing, after: ['copied_from' => $sources[$listing->variant_id]]);
            }

            return new CopiedListings($added, count($saved->alreadyThere), $failed);
        });
    }
}
