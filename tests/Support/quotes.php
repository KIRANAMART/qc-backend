<?php

declare(strict_types=1);

use App\Modules\Catalog\Contracts\Listings\FindsListingPrices;
use App\Modules\Catalog\Contracts\StoreGoods\FindsStorePrices;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Pricing\Application\Prices\FindStorePrices;
use App\Modules\Pricing\Application\VendorPrices\FindListingPrices;
use App\Modules\Pricing\Contracts\Quotes\FeeTable;
use App\Modules\Pricing\Domain\Models\PriceChange;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Domain\Models\VendorPrice;
use App\Modules\Stores\Domain\Models\DarkStore;

/*
 * Helpers of the bill tests (KAN-444). Prices are the real ones here; only the stock is a stand-in, until KAN-84.
 */

require_once __DIR__.'/coupons.php';

const QUOTES = '/customer/v1/pricing/quotes';

const SHOP_PRICES = '/customer/v1/pricing/prices';

function realPrices(): void
{
    storeGoods();
    listingNumbers();
    app()->bind(FindsStorePrices::class, FindStorePrices::class);
    app()->bind(FindsListingPrices::class, FindListingPrices::class);
}

/** Our store sells a new product of one size at this price, for 40 days already. */
function sold(DarkStore $store, string $name, int $price, ?int $mrp = null, int $stock = 10, array $fields = []): ProductVariant
{
    $size = onShelf($store, $name, shelf(), $price, $stock, $fields)->variants()->firstOrFail();
    $size->update(['mrp_paise' => $mrp ?? $price]);
    StorePrice::factory()->create(['store_id' => $store->id, 'pack_size_id' => $size->id, 'product_id' => $size->product_id,
        'price_paise' => $price, 'mrp_paise' => $mrp ?? $price, 'started_at' => now()->subDays(40)]);
    began($size, $price, 40, $store);

    return $size;
}

/** A vendor sells the same pack size, for 40 days already. */
function vendorSells(VendorLocation $shop, ProductVariant $size, int $price, int $stock = 10): VendorListing
{
    $listing = listing($shop->vendor, $size->product, $shop, $price, $stock);
    VendorPrice::factory()->create(['listing_id' => $listing->id, 'vendor_id' => $shop->vendor_id, 'location_id' => $shop->id, 'pack_size_id' => $size->id,
        'product_id' => $size->product_id, 'price_paise' => $price, 'mrp_paise' => $size->mrp_paise, 'started_at' => now()->subDays(40)]);
    began($size, $price, 40, $listing);

    return $listing;
}

/** A line of the price history. */
function began(ProductVariant $size, int $price, int $daysAgo, DarkStore|VendorListing $seller): void
{
    PriceChange::query()->create([
        ...($seller instanceof DarkStore ? ['store_id' => $seller->id] : ['listing_id' => $seller->id, 'vendor_id' => $seller->vendor_id]),
        'product_id' => $size->product_id, 'pack_size_id' => $size->id, 'new_price_paise' => $price, 'mrp_paise' => $size->mrp_paise,
        'source' => 'hand', 'changed_at' => now()->subDays($daysAgo),
    ]);
}

/** Another price of our store since so many days. */
function changedTo(DarkStore $store, ProductVariant $size, int $price, int $daysAgo = 0): void
{
    storePrice($store, $size)?->update(['price_paise' => $price, 'started_at' => now()->subDays($daysAgo)]);
    began($size, $price, $daysAgo, $store);
}

/** @return array{pack_size_id: string, listing_id: string|null, quantity: int} */
function item(ProductVariant $size, int $quantity = 1, ?VendorListing $from = null, array $more = []): array
{
    return ['pack_size_id' => $size->id, 'listing_id' => $from?->id, 'quantity' => $quantity, ...$more];
}

/** The fees that the migration of KAN-442 adds: ₹25, ₹15 from ₹99, free from ₹199, small cart ₹20 below ₹99, handling ₹5. */
function firstFees(): FeeTable
{
    return new FeeTable([['from_paise' => 0, 'fee_paise' => 2500], ['from_paise' => 9900, 'fee_paise' => 1500]], 19900, ['below_paise' => 9900, 'fee_paise' => 2000], 500);
}
