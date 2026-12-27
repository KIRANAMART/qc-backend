<?php

declare(strict_types=1);

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\FindsOffers;
use App\Modules\Partners\Contracts\ProductGroup;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Stores\Contracts\Serviceability\NearestCity;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use App\Modules\Stores\Contracts\Serviceability\ServiceableStore;
use App\Modules\Stores\Contracts\Serviceability\ServiceableVendorLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-371: what customers may be shown (FindsOffers), and who is the default seller (decision A17). The customer pages come
 * with KAN-372.
 */

require_once __DIR__.'/../../Support/catalog.php';
require_once __DIR__.'/../../Support/products.php';
require_once __DIR__.'/../../Support/partners.php';
require_once __DIR__.'/../../Support/listings.php';

uses(RefreshDatabase::class);

/** A place these locations deliver to: [location, minutes, open now]. */
function placeNear(array $locations, ?ServiceableStore $store = null, ?int $eta = 12): Serviceability
{
    $city = new NearestCity('01kcxnkn0wn000000000000000', 'Bengaluru');
    $place = match (true) {
        $store === null => Serviceability::outside($city),
        $eta === null => Serviceability::closed($store, $city, null, null),
        default => Serviceability::open($store, $city, $eta),
    };

    return $place->withVendorLocations(array_map(fn (array $row): ServiceableVendorLocation => new ServiceableVendorLocation(
        $row[0]->id, $row[0]->vendor_id, 'Shop', $city->id, $row[1], $row[2] ?? true), $locations));
}

function shopOf(array $vendor = []): VendorLocation
{
    return VendorLocation::factory()->open()->create(['vendor_id' => Vendor::factory()->create($vendor)->id]);
}

beforeEach(function (): void {
    listingNumbers();
    $this->milk = milk();
    $this->size = $this->milk->variants[0]->id;
    $this->offers = fn (Serviceability $place): array => array_map(fn (array $offers): array => array_column($offers, 'listingId'), app(FindsOffers::class)->at($place));
});

it('hides everything of a suspended vendor', function (): void {
    $shop = shopOf();
    $listing = listing($shop->vendor, $this->milk, $shop, 2700, 5);
    expect(($this->offers)(placeNear([[$shop, 30]])))->toBe([$this->size => [$listing->id]]);

    catalogStaff()->postJson(vendorPath($shop->vendor, 'suspend'), ['reason' => 'food_safety'])->assertSuccessful();
    expect(($this->offers)(placeNear([[$shop, 30]])))->toBe([]);

    catalogStaff()->postJson(vendorPath($shop->vendor, 'reactivate'), ['note' => 'Fixed'])->assertSuccessful();
    expect(($this->offers)(placeNear([[$shop, 30]])))->toBe([$this->size => [$listing->id]]);
});

it('offers only listings that are live', function (): void {
    $shop = shopOf();
    listing($shop->vendor, milk('Paused'), $shop, 2700, 5, ['paused_at' => now()]);
    listing($shop->vendor, milk('No price'), $shop, null, 5);
    listing($shop->vendor, milk('No stock'), $shop, 2700);
    listing($shop->vendor, milk('Hidden', ['status' => 'hidden']), $shop, 2700, 5);
    listing($shop->vendor, milk('Soap', ['category_id' => shelf('Soap', 'frozen', false)->id]), $shop, 2700, 5);
    expect(($this->offers)(placeNear([[$shop, 30]])))->toBe([]);

    // Medicines go with the licence.
    $shop->vendor->update(['sells' => [ProductGroup::BasicMedicines], 'drug_licence_number' => 'KA-1', 'drug_licence_valid_until' => now()->addDay()]);
    $drops = listing($shop->vendor, $syrup = milk('Drops', ['category_id' => shelf('Drops', 'basic_medicines', false)->id]), $shop, 2700, 5);
    expect(($this->offers)(placeNear([[$shop, 30]])))->toBe([$syrup->variants[0]->id => [$drops->id]]);
    $shop->vendor->update(['drug_licence_valid_until' => now()->subDays(2)]);
    expect(($this->offers)(placeNear([[$shop, 30]])))->toBe([])
        ->and(($this->offers)(placeNear([])))->toBe([]);
});

it('puts the seller first that can sell now, is fastest, then cheapest', function (): void {
    [$closed, $soldOut, $slow, $dear, $cheap] = [shopOf(), shopOf(), shopOf(), shopOf(), shopOf()];
    $ids = [];
    foreach ([[$closed, 2000, 5], [$soldOut, 2000, 0], [$slow, 2000, 5], [$dear, 2800, 5], [$cheap, 2700, 5]] as [$shop, $price, $stock]) {
        $ids[] = listing($shop->vendor, $this->milk, $shop, $price, $stock)->id;
    }
    $place = placeNear([[$closed, 10, false], [$soldOut, 15], [$slow, 45], [$dear, 20], [$cheap, 20]]);

    expect(($this->offers)($place))->toBe([$this->size => [$ids[4], $ids[3], $ids[2], $ids[0], $ids[1]]]);
    $first = app(FindsOffers::class)->at($place, [$this->size])[$this->size][0];
    expect($first->canSellNow())->toBeTrue()->and($first->pricePaise)->toBe(2700)->and($first->locationId)->toBe($cheap->id)->and($first->storeId)->toBeNull()
        ->and(app(FindsOffers::class)->at($place, []))->toBe([]);
});

it('sells stock of vendors in our dark store from that store', function (): void {
    $vendor = Vendor::factory()->create(['delivery_mode' => DeliveryMode::DarkStoreStock]);
    $listing = listing($vendor, $this->milk, null, 2600, 5);
    listing(Vendor::factory()->create(['delivery_mode' => DeliveryMode::DarkStoreStock]), $this->milk, null, 2000, 5);
    $store = new ServiceableStore('01kcxnkn0wn000000000000001', 'Jayanagar', $vendor->city_id);

    $offer = app(FindsOffers::class)->at(placeNear([], $store))[$this->size][0];
    expect($offer->listingId)->toBe($listing->id)->and($offer->storeId)->toBe($store->id)->and($offer->deliveryMinutes)->toBe(12)
        ->and($offer->canSellNow())->toBeTrue()->and(listingNumbers()->askedStore)->toBe($store->id)
        ->and(($this->offers)(placeNear([], $store)))->toBe([$this->size => [$listing->id]])
        ->and(app(FindsOffers::class)->at(placeNear([], $store, null))[$this->size][0]->canSellNow())->toBeFalse()
        ->and(($this->offers)(placeNear([])))->toBe([]);

    // Its old listings at own shops, or a vendor that delivers itself, do not come from our store.
    $vendor->update(['delivery_mode' => DeliveryMode::OwnDelivery]);
    expect(($this->offers)(placeNear([], $store)))->toBe([]);
});

it('tells Pricing and Inventory about the listings of one vendor only', function (): void {
    $shop = shopOf();
    $listing = listing($shop->vendor, $this->milk, $shop);
    $this->milk->brand->update(['price_rule' => 'mrp_only']);

    $summary = app(FindsListings::class)->ofVendor($shop->vendor_id, [$listing->id])[$listing->id];
    expect($summary->label)->toBe('Toned milk, 500 ml')->and($summary->mrpPaise)->toBe(5000)->and($summary->priceRule)->toBe('mrp_only')
        ->and(app(FindsListings::class)->ofVendor(Vendor::factory()->create()->id, [$listing->id]))->toBe([]);
});
