<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Domain\Models\VendorPrice;
use App\Modules\Pricing\Domain\PriceMath;
use Illuminate\Support\Facades\DB;

/** POST /vendor/v1/pricing/prices: the vendor's own prices, many in one go. A wrong one does not hold up the others. */
final class SaveVendorPrices
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly FindsListings $listings,
        private readonly VendorPriceLimits $limits,
        private readonly WriteVendorPrices $write,
        private readonly PriceTransaction $transaction,
    ) {}

    /** @param  array<string, array{price: int, version: int|null}>  $prices  by listing id */
    public function __invoke(array $prices, bool $confirmUnusual): ChangedListingPrices
    {
        $shop = $this->vendor->shop();

        return DB::transaction(function () use ($shop, $prices, $confirmUnusual): ChangedListingPrices {
            // Listings before prices, see PriceTransaction. One of another vendor is simply not there.
            $listings = $this->listings->lockOfVendor($shop->id, array_map(strval(...), array_keys($prices)));

            return $this->transaction->run(function () use ($listings, $prices, $confirmUnusual): ChangedListingPrices {
                // Read again: the MRP may have changed while we waited for the lock.
                $listings = $listings === [] ? [] : $this->listings->ofVendor(reset($listings)->vendorId, array_map(strval(...), array_keys($listings)));
                $rows = VendorPrice::query()->whereIn('listing_id', array_keys($listings))->get()->keyBy('listing_id');
                $result = new ChangedListingPrices;
                $writes = [];
                foreach ($prices as $id => ['price' => $price, 'version' => $version]) {
                    $listing = $listings[$id] ?? null;
                    $row = $rows->get($id);
                    try {
                        if ($listing === null) {
                            throw PricingException::listingNotFound();
                        }
                        if ($version !== null && $version !== ($row->version ?? 0)) {
                            throw PricingException::changedByOthers($row?->updated_by_name, $row?->price_paise);
                        }
                        $this->limits->check($listing->packSize, $price);
                        if (! $confirmUnusual && PriceMath::isUnusual($row?->price_paise, $price)) {
                            throw PricingException::needsConfirmation($price, [$listing->label]);
                        }
                    } catch (PricingException $e) {
                        $result->failed($id, $e);

                        continue;
                    }
                    $writes[] = new VendorPriceWrite($listing, $row, $price);
                    $result->done[] = $id;
                }
                ($this->write)($writes, $this->vendor->author());

                return $result;
            });
        });
    }
}
