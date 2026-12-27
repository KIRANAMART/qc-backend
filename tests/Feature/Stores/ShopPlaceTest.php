<?php

declare(strict_types=1);

use App\Modules\Stores\Contracts\Serviceability\FindsShopPlace;
use App\Modules\Stores\Contracts\Serviceability\ShopPlaceKind;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Geo\GeoPoint;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-410: which store the shop pages show: the one that delivers to the visitor, else one to look around in.
 */

require_once __DIR__.'/../../Support/shop.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Kolkata'));
    config(['stores.main_store' => '']);
    $this->place = fn (?GeoPoint $visitor = null): array => [
        ($answer = app(FindsShopPlace::class)->for($visitor))->kind, $answer->serviceability->store?->id,
    ];
});

it('shows the store that delivers to the visitor', function (): void {
    ourStore();
    $near = ourStore(['name' => 'Whitefield', 'location' => new GeoPoint(12.97, 77.75)]);

    expect(($this->place)($near->location))->toBe([ShopPlaceKind::Delivers, $near->id]);
});

it('also delivers where only a vendor does, without a store of ours', function (): void {
    ourStore();
    $pin = new GeoPoint(12.90, 77.50);
    shopNear($pin);

    expect(($this->place)($pin))->toBe([ShopPlaceKind::Delivers, null]);
});

it('shows the main store to visitors without a place: the chosen one, else the first open one', function (): void {
    DarkStore::factory()->for(City::factory()->live()->create())->closed()->servingWithin(2)->openDaily()->create();
    $first = ourStore();
    $second = ourStore(['location' => new GeoPoint(12.97, 77.75)]);
    expect(($this->place)())->toBe([ShopPlaceKind::MainStore, $first->id]);

    config(['stores.main_store' => $second->code]);
    expect(($this->place)())->toBe([ShopPlaceKind::MainStore, $second->id]);

    // A code that does not exist must not empty the shop.
    config(['stores.main_store' => 'XXX-99']);
    expect(($this->place)())->toBe([ShopPlaceKind::MainStore, $first->id]);
});

it('shows the nearest store of the city where nobody delivers, and the main store far away', function (): void {
    $main = ourStore();
    $near = ourStore(['location' => new GeoPoint(12.97, 77.75)]);

    expect(($this->place)(new GeoPoint(12.97, 77.80)))->toBe([ShopPlaceKind::NearestStore, $near->id])
        ->and(($this->place)(new GeoPoint(28.6, 77.2)))->toBe([ShopPlaceKind::MainStore, $main->id]);
});

it('never shows a store that did not open yet or of a city that is not live', function (): void {
    DarkStore::factory()->for(City::factory()->live()->create())->create();
    DarkStore::factory()->for(City::factory()->create())->open()->servingWithin(2)->openDaily()->create();

    expect(($this->place)())->toBe([ShopPlaceKind::MainStore, null]);
});
