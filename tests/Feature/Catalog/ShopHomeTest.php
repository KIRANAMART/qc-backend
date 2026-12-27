<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Geo\GeoPoint;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-410 (CAT-B5.1): GET /customer/v1/catalog/home
 */

require_once __DIR__.'/../../Support/shop.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Kolkata'));
    config(['catalog.shop.range_seconds' => 0, 'stores.main_store' => '']);
    listingNumbers();
    storeGoods();
    $this->store = ourStore();
    $this->home = fn (?GeoPoint $place = null): array => visitor($place)->getJson(SHOP.'/home')->assertOk()->json('data');
    $this->names = fn (array $row): array => array_column($row['products'], 'name');
});

it('shows categories and rows of the store that delivers, without a login', function (): void {
    foreach (range(1, 5) as $number) {
        onShelf($this->store, "Milk {$number}", shelf('Milk'), price: 5000);
    }
    $other = ourStore(['name' => 'Whitefield', 'location' => new GeoPoint(12.97, 77.75)]);
    onShelf($other, 'Bread', shelf('Bread'));

    $home = ($this->home)($this->store->location);
    expect($home['place'])->toMatchArray(['kind' => 'delivers', 'eta_minutes' => 15])
        ->and($home['place']['store'])->toBe(['id' => $this->store->id, 'name' => 'Indiranagar', 'open_now' => true])
        ->and(array_column($home['categories'], 'name'))->toBe(['All Milk'])
        ->and($home['rows'])->toHaveCount(1)
        ->and($home['rows'][0]['category']['slug'])->toBe('all-milk')
        // Newest first while everything else is equal.
        ->and(($this->names)($home['rows'][0]))->toBe(['Milk 5', 'Milk 4', 'Milk 3', 'Milk 2', 'Milk 1']);

    $there = ($this->home)($other->location);
    expect(array_column($there['categories'], 'name'))->toBe(['All Bread'])->and($there['rows'])->toBe([]);
});

it('starts with the best offers and leaves out sold out products and short rows', function (): void {
    foreach (['A' => 4000, 'B' => 2500, 'C' => 4500, 'D' => 4750, 'E' => 4800] as $name => $price) {
        onShelf($this->store, $name, shelf('Milk'), $price);
    }
    onShelf($this->store, 'Gone', shelf('Milk'), 1000, stock: 0);
    foreach (range(1, 3) as $number) {
        onShelf($this->store, "Bread {$number}", shelf('Bread'), 5000);
    }

    $home = ($this->home)();
    expect(array_map($this->names, $home['rows']))->toBe([['B', 'A', 'C', 'D'], ['E', 'D', 'C', 'B', 'A']])
        ->and($home['rows'][0]['category'])->toBeNull()
        ->and(array_column($home['categories'], 'name'))->toBe(['All Milk', 'All Bread'])
        ->and($home['place']['kind'])->toBe('main_store');
});

it('keeps to 6 rows of 12', function (): void {
    foreach (range(1, 7) as $row) {
        foreach (range(1, $row === 1 ? 14 : 4) as $number) {
            onShelf($this->store, "P {$row}-{$number}", shelf("Shelf {$row}"), 5000);
        }
    }

    $home = ($this->home)();
    expect($home['rows'])->toHaveCount(6)->and($home['rows'][0]['products'])->toHaveCount(12)->and($home['categories'])->toHaveCount(7);
});

it('shows even one product where only a local shop delivers', function (): void {
    $pin = new GeoPoint(12.90, 77.50);
    $shop = shopNear($pin);
    listing($shop->vendor, milk(), $shop, 4900, 5);

    $home = ($this->home)($pin);
    expect($home['place'])->toMatchArray(['kind' => 'delivers', 'store' => null])
        ->and(array_map($this->names, $home['rows']))->toBe([['Toned milk']]);
});

it('hides what staff hide', function (string $what): void {
    foreach (range(1, 4) as $number) {
        onShelf($this->store, "Milk {$number}", shelf('Milk'), 5000);
    }
    match ($what) {
        'product' => Product::query()->where('name', 'Milk 1')->update(['status' => 'hidden']),
        'pack size' => Product::query()->where('name', 'Milk 1')->firstOrFail()->variants()->update(['status' => 'hidden']),
        'category' => shelf('Milk')->update(['status' => 'hidden']),
        'main category' => Category::query()->whereNull('parent_id')->update(['status' => 'hidden']),
    };

    expect(($this->home)()['rows'])->toBe([]);
})->with(['product', 'pack size', 'category', 'main category']);

it('is empty but fine before we have a store', function (): void {
    DarkStore::query()->update(['status' => 'setup']);

    expect(($this->home)())->toMatchArray(['categories' => [], 'rows' => []])
        ->and(($this->home)()['place'])->toMatchArray(['kind' => 'main_store', 'store' => null, 'city' => null]);
});

it('refuses a place that is none', function (string $place): void {
    $this->withHeader('X-Delivery-Location', $place)->getJson(SHOP.'/home')->assertStatus(400)
        ->assertJsonPath('code', 'VALIDATION_FAILED')->assertJsonPath('errors.0.field', 'X-Delivery-Location');
})->with(['12.97', 'here,there', '91,10', '10,181', '12.97,77.64,3']);

it('reads what is sold once a minute per place, but prices and stock on the cards always', function (): void {
    config(['catalog.shop.range_seconds' => 60]);
    $milk = array_map(fn (int $number): Product => onShelf($this->store, "Milk {$number}", shelf('Milk'), 5000), range(1, 5));
    expect(($this->home)()['rows'][0]['products'])->toHaveCount(5);

    onShelf($this->store, 'New', shelf('Milk'), 5000);
    stockUp($this->store, $milk[0], 4900);
    stockUp($this->store, $milk[1], 5000, 0);
    $row = ($this->home)()['rows'][0];
    expect(($this->names)($row))->toBe(['Milk 5', 'Milk 4', 'Milk 3', 'Milk 1'])
        ->and($row['products'][3]['sizes'][0]['seller']['price_paise'])->toBe(4900);

    $this->travel(61)->seconds();
    expect(($this->names)(($this->home)()['rows'][0]))->toBe(['New', 'Milk 5', 'Milk 4', 'Milk 3', 'Milk 1']);

    // The same store, but a vendor shop 4 km north only delivers in the north of its area: another place.
    $shop = shopNear($this->store->location->towards(0, 4));
    listing($shop->vendor, milk('Vendor milk'), $shop, 5000, 5);
    [$north, $south] = [$this->store->location->towards(0, 1.5), $this->store->location->towards(180, 1.5)];
    expect(($this->names)(($this->home)($north)['rows'][0]))->toContain('Vendor milk')
        ->and(($this->names)(($this->home)($south)['rows'][0]))->not->toContain('Vendor milk');
});
