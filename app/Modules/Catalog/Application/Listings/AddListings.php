<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Products\ProductErrors;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Contracts\VendorShop;

/** POST /vendor/v1/catalog/listings: one listing for each picked size and location of a product, all or nothing. */
final class AddListings
{
    public function __construct(
        private readonly VendorTransaction $transaction,
        private readonly FindProductToSell $find,
        private readonly CheckPickedLocations $locations,
        private readonly SaveListings $save,
        private readonly CurrentVendorUser $user,
        private readonly ListingAudit $audit,
    ) {}

    /**
     * @param  list<string>  $packSizeIds
     * @param  list<string>  $locationIds
     */
    public function __invoke(VendorShop $shop, string $productId, array $packSizeIds, array $locationIds): SavedListings
    {
        return $this->transaction->run($shop->id, function () use ($shop, $productId, $packSizeIds, $locationIds): SavedListings {
            $product = ($this->find)($shop, $productId);

            $errors = new ProductErrors;
            $places = ($this->locations)($shop, $locationIds, $errors);
            $wanted = [];
            foreach (array_values(array_unique($packSizeIds)) as $index => $id) {
                $packSize = $product->variants->first(fn (ProductVariant $variant): bool => $variant->id === $id && $variant->status === CatalogStatus::Active);
                if ($packSize === null) {
                    $errors->add("pack_size_ids.{$index}", 'This size is not in the catalog any more. Reload the page and pick again.');
                }
                foreach ($places as $locationId) {
                    $wanted[] = ['variant_id' => $id, 'location_id' => $locationId];
                }
            }
            $errors->throwIfAny();

            $saved = ($this->save)($shop->id, $wanted, $this->user->id(), $this->user->name(), max: (int) config('catalog.vendors.max_listings'));
            if ($saved->added !== []) {
                $this->audit->record('vendor_listing.added', 'product', $product->id, $shop, after: [
                    'product' => "{$product->displayNumber()} {$product->name}",
                    'pack_sizes' => $product->variants->whereIn('id', $packSizeIds)->map(fn (ProductVariant $variant): string => $variant->label())->values()->all(),
                    'location_ids' => array_values(array_filter($places)),
                    'listings' => count($saved->added),
                ]);
            }

            return $saved;
        });
    }
}
