<?php

declare(strict_types=1);

use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Support\Geo\GeoPoint;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

/*
 * KAN-480: GET /customer/v1/pricing/prices, the prices on cards and the product page (wireframe KAN-466).
 */

require_once __DIR__.'/../../Support/quotes.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    config(['stores.main_store' => '']);
    realPrices();
    $this->store = ourStore();
    $this->prices = fn (string ...$ids): TestResponse => visitor($this->store->location)->getJson(SHOP_PRICES.'?'.http_build_query(['pack_size_ids' => $ids]));
});

it('gives the price, "% off MRP" and the lowest price of 30 days', function (): void {
    $lowered = sold($this->store, 'Atta', 22900, 24500);
    changedTo($this->store, $lowered, 21900, 8);
    $steady = sold($this->store, 'Rice', 36500, 42000);
    $raised = sold($this->store, 'Drink', 8200, 9900);
    changedTo($this->store, $raised, 8500, 5);
    $atMrp = sold($this->store, 'Milk', 2800);
    $loose = sold($this->store, 'Onion', 3000, 9000, fields: ['sold_as' => 'loose']);

    $found = ($this->prices)($lowered->id, $steady->id, $raised->id, $atMrp->id, $loose->id)->assertOk();
    expect($found->json('data.0'))->toBe(['pack_size_id' => $lowered->id, 'sellers' => [[
        'listing_id' => null, 'vendor_id' => null, 'name' => 'Indiranagar', 'in_stock' => true, 'price_paise' => 21900, 'mrp_paise' => 24500, 'off_percent' => 10,
        'lowest_price' => ['paise' => 22900, 'kind' => 'before_this_price', 'from' => now()->subDays(38)->format(DATE_ATOM), 'until' => now()->subDays(8)->format(DATE_ATOM)],
    ]]])
        ->and($found->json('data.*.sellers.0.off_percent'))->toBe([10, 13, null, null, null])
        ->and($found->json('data.*.sellers.0.lowest_price.paise'))->toBe([22900, 36500, 8200, null, null])
        ->and($found->json('data.*.sellers.0.mrp_paise'))->toBe([24500, 42000, 9900, 2800, null]);
});

it('compares only with the same seller in the same store', function (): void {
    $atta = sold($this->store, 'Atta', 21900, 24500);
    $far = ourStore(['name' => 'Whitefield', 'location' => new GeoPoint(12.97, 77.75)]);
    began($atta, 10000, 20, $far);
    $listing = vendorSells(shopNear($this->store->location), $atta, 23000);

    ($this->prices)($atta->id)->assertJsonPath('data.0.sellers.*.listing_id', [null, $listing->id])
        ->assertJsonPath('data.0.sellers.*.lowest_price.paise', [21900, 23000])->assertJsonPath('data.0.sellers.*.off_percent', [10, 6]);
});

it('promises nothing for the first price', function (): void {
    $first = onShelf($this->store, 'Chips', shelf(), 4000)->variants()->firstOrFail();
    StorePrice::factory()->create(['store_id' => $this->store->id, 'pack_size_id' => $first->id, 'started_at' => now()->subDays(3)]);
    began($first, 4000, 3, $this->store);

    ($this->prices)($first->id)->assertJsonPath('data.0.sellers.0.price_paise', 4000)->assertJsonPath('data.0.sellers.0.mrp_paise', 5000)
        ->assertJsonPath('data.0.sellers.0.off_percent', null)->assertJsonPath('data.0.sellers.0.lowest_price', null);
});

it('leaves out what is not sold there, and shows the main store without a place', function (): void {
    $milk = sold($this->store, 'Milk', 2800);
    $gone = sold($this->store, 'Bread', 4000, stock: 0);

    ($this->prices)($gone->id, '01kdhqvz0000000000000000aa', $milk->id)->assertOk()->assertJsonPath('data.*.pack_size_id', [$gone->id, $milk->id])->assertJsonPath('data.0.sellers.0.in_stock', false);
    visitor(null)->getJson(SHOP_PRICES."?pack_size_ids[]={$milk->id}")->assertOk()->assertJsonCount(1, 'data');
    visitor(null)->getJson(SHOP_PRICES)->assertStatus(400);
    ($this->prices)('milk')->assertStatus(400);
    ($this->prices)(...array_fill(0, 101, $milk->id))->assertStatus(400);
});
