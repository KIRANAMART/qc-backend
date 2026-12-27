<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Products\ProductErrors;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Partners\Contracts\VendorShop;

/**
 * Turns the ticked locations into places to sell. Locations of other vendors are answered like unknown ones. Inside
 * VendorTransaction no location can disappear between this check and saving.
 */
final class CheckPickedLocations
{
    public function __construct(private readonly FindsVendorShops $shops) {}

    /**
     * @param  list<string>  $picked
     * @return non-empty-list<string|null>|array{} [null] for a vendor with stock in our dark stores; empty = an error was added
     */
    public function __invoke(VendorShop $shop, array $picked, ProductErrors $errors): array
    {
        if (! $shop->usesOwnLocations) {
            if ($picked !== []) {
                $errors->add('location_ids', 'Your stock is in our dark stores, so there is no location to pick.');
            }

            return [null];
        }

        if ($picked === []) {
            $errors->add('location_ids', 'Pick at least one location.');
        } elseif (array_diff($picked, $this->shops->locationIds($shop->id)) !== []) {
            $errors->add('location_ids', 'A location does not exist any more. Reload the page and pick again.');
        }

        return array_values(array_unique($picked));
    }
}
