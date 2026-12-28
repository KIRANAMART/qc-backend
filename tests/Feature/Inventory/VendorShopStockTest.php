<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
 * KAN-502: what customers see of the stock of vendors. Prices and stock are the real ones, and the shop keeps its lists for a minute.
 */

require_once __DIR__.'/../../Support/shop.php';
require_once __DIR__.'/../../Support/vendor-stock.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    config(['catalog.shop.range_seconds' => 60, 'stores.main_store' => '']);
    $this->store = ourStore();
    /** Names in the category => can it be bought now? */
    $this->shown = fn (): array => array_column(visitor($this->store->location)->getJson(SHOP.'/categories/'.shelf()->slug.'/products')->assertOk()->json('data'), 'in_stock', 'name');
});

function onSale(TestCase $vendor, VendorListing $listing): VendorListing
{
    $vendor->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $listing->id, 'price_paise' => 4500]]])->assertOk()->assertJsonPath('data.done', [$listing->id]);

    return $listing;
}

it('shows a product of a vendor with its first number, and sold out at once', function (): void {
    /** @var VendorLocation $place */
    $place = shopNear($this->store->location);
    $milk = goods($place);
    $portal = fn (): TestCase => vendorPortal($place->vendor);
    onSale($portal(), $milk);
    expect(($this->shown)())->toBe([]);

    typeStock($portal(), $milk, 5);
    expect(($this->shown)())->toBe(['Toned milk' => true]);
    $portal()->postJson(MY_STOCK."/{$milk->id}/mark-sold-out")->assertNoContent();
    expect(($this->shown)())->toBe(['Toned milk' => false]);
    $portal()->postJson(MY_STOCK."/{$milk->id}/sell-again")->assertNoContent();
    expect(($this->shown)())->toBe(['Toned milk' => true]);
    // The last piece goes to an order.
    promise($milk, 5);
    expect(($this->shown)())->toBe(['Toned milk' => false]);
});

it('sells goods of a vendor in our store only where they are', function (): void {
    $vendor = shopNear($this->store->location, vendor: ['delivery_mode' => DeliveryMode::DarkStoreStock])->vendor;
    $rice = onSale(vendorPortal($vendor), listing($vendor, packOf(name: 'Rice')->product, null));
    goodsInOurStore($rice, priceStore($this->store->city), 40);
    expect(($this->shown)())->toBe([]);
    goodsInOurStore($rice, $this->store, 3);
    expect(($this->shown)())->toBe(['Rice' => true]);
});
