<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Support\Geo\GeoPoint;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-449: the shop keeps for a minute what is sold at a place. A changed price does not wait for that.
 */

require_once __DIR__.'/../../Support/quotes.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    config(['catalog.shop.range_seconds' => 60, 'stores.main_store' => '']);
    realPrices();
    $this->store = ourStore();
    $this->cheap = sold($this->store, 'Cheap', 2000, 9000);
    $this->dear = sold($this->store, 'Dear', 6000, 9000);
    /** Names in the category, the lowest price first, as the kept list has them. */
    $this->names = fn (?GeoPoint $place = null): array => visitor($place ?? $this->store->location)
        ->getJson(SHOP."/categories/{$this->cheap->product->category->slug}/products?sort=price_low")->assertOk()->json('data.*.name');
});

function newPack(string $name): ProductVariant
{
    $size = milk($name, ['category_id' => shelf()->id])->variants()->firstOrFail();
    $size->update(['mrp_paise' => 9000]);

    return $size;
}

it('shows a new price of our store at once, and nothing of a change that was rolled back', function (): void {
    expect(($this->names)())->toBe(['Cheap', 'Dear']);
    $staff = storeStaff('admin');

    setPrice($staff, $this->store, $this->dear, 1500);
    expect(($this->names)())->toBe(['Dear', 'Cheap']);

    // On sale for the first time: only the price was missing.
    $first = newPack('First');
    stockUp($this->store, $first, stock: 5);
    expect(($this->names)())->toBe(['Dear', 'Cheap']);
    setPrice($staff, $this->store, $first, 1000);
    expect(($this->names)())->toBe(['First', 'Dear', 'Cheap']);

    $rounds = fn (): mixed => cache()->get("catalog.shop.round.v1.store.{$this->store->id}");
    $before = $rounds();
    DB::beginTransaction();
    setPrice($staff, $this->store, $first, 7000);
    DB::rollBack();
    expect($rounds())->toBe($before)->not->toBeNull();
});

it('keeps the lists of other stores', function (): void {
    $far = ourStore(['name' => 'Whitefield', 'location' => new GeoPoint(12.97, 77.75)]);
    stockUp($far, $this->cheap);
    ($this->names)($far->location);
    setPrice(storeStaff('admin'), $this->store, $this->cheap, 2500);

    expect(cache()->get("catalog.shop.round.v1.store.{$far->id}"))->toBeNull()
        ->and(cache()->get("catalog.shop.round.v1.store.{$this->store->id}"))->not->toBeNull();
});

it('shows a new price of a vendor at once, from its own shop and from our store', function (): void {
    $near = shopNear($this->store->location);
    $inOurStore = shopNear($this->store->location, vendor: ['delivery_mode' => DeliveryMode::DarkStoreStock]);
    $own = listing($near->vendor, newPack('Own shop')->product, $near, stock: 5);
    $kept = listing($inOurStore->vendor, newPack('In our store')->product, null, stock: 5);
    expect(($this->names)())->toBe(['Cheap', 'Dear']);

    vendorPortal($near->vendor)->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $own->id, 'price_paise' => 5000]]])->assertOk()->assertJsonPath('data.done', [$own->id]);
    expect(($this->names)())->toBe(['Cheap', 'Own shop', 'Dear']);

    vendorPortal($inOurStore->vendor)->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $kept->id, 'price_paise' => 5500]]])->assertOk()->assertJsonPath('data.done', [$kept->id]);
    expect(($this->names)())->toBe(['Cheap', 'Own shop', 'In our store', 'Dear']);
});
