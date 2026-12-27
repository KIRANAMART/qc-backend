<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Support\Geo\GeoPoint;
use Carbon\CarbonImmutable;
use Database\Factories\ProductFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

/*
 * KAN-410 (CAT-B5.1): GET /customer/v1/catalog/categories/{slug}/products
 */

require_once __DIR__.'/../../Support/shop.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Kolkata'));
    config(['catalog.shop.range_seconds' => 0, 'stores.main_store' => '']);
    listingNumbers();
    storeGoods();
    $this->store = ourStore();
    $this->page = fn (array $query = [], string $slug = 'milk', ?GeoPoint $place = null): TestResponse => visitor($place)->getJson(SHOP."/categories/{$slug}/products?".http_build_query($query))->assertOk();
    $this->names = fn (array $query = [], string $slug = 'milk', ?GeoPoint $place = null): array => array_column(($this->page)($query, $slug, $place)->json('data'), 'name');
});

it('returns only products sold at the store that delivers', function (): void {
    $other = ourStore(['name' => 'Whitefield', 'location' => new GeoPoint(12.97, 77.75)]);
    onShelf($this->store, 'Here', shelf());
    onShelf($other, 'There', shelf());
    // Active, but nobody sells it; no price; no stock number.
    ProductFactory::new()->create(['name' => 'Nowhere', 'category_id' => shelf()->id]);
    $noPrice = onShelf($this->store, 'No price', shelf());
    unset(storeGoods()->prices[$this->store->id][$noPrice->variants()->firstOrFail()->id]);
    $shop = shopNear($other->location);
    listing($shop->vendor, milk('Vendor there'), $shop, 2700, 5);

    expect(($this->names)(place: $this->store->location))->toBe(['Here'])
        ->and(($this->names)(place: $other->location))->toEqualCanonicalizing(['There', 'Vendor there'])
        ->and(($this->names)())->toBe(['Here']);
});

it('has everything below the category, with path and menus', function (): void {
    $main = Category::factory()->create(['name' => 'Dairy']);
    [$milk, $curd, $empty] = array_map(fn (string $name): Category => Category::factory()->below($main)->create(['name' => $name]), ['Milk', 'Curd', 'Empty']);
    $toned = Category::factory()->below($milk)->create(['name' => 'Toned']);
    Category::factory()->below($milk)->create(['name' => 'Nothing here']);
    onShelf($this->store, 'Toned milk', $toned);
    onShelf($this->store, 'Curd', $curd);

    $page = ($this->page)([], 'dairy');
    expect(array_column($page->json('data'), 'name'))->toBe(['Curd', 'Toned milk'])
        ->and(array_column($page->json('meta.details.sub_categories'), 'name'))->toBe(['Milk', 'Curd'])
        ->and($page->json('meta.details.third_level'))->toBe([]);

    $page = ($this->page)([], 'toned');
    expect(array_column($page->json('data'), 'name'))->toBe(['Toned milk'])
        ->and($page->json('meta.details.category'))->toMatchArray(['name' => 'Toned', 'products' => 1,
            'path' => [['name' => 'Dairy', 'slug' => 'dairy'], ['name' => 'Milk', 'slug' => 'milk'], ['name' => 'Toned', 'slug' => 'toned']]])
        ->and(array_column($page->json('meta.details.third_level'), 'name'))->toBe(['Toned']);

    // An empty category is a page without products, and stays in its menu while the customer is there.
    $page = ($this->page)([], 'empty');
    expect($page->json('data'))->toBe([])->and($page->json('meta.total'))->toBe(0)
        ->and(array_column($page->json('meta.details.sub_categories'), 'name'))->toBe(['Milk', 'Curd', 'Empty']);

    $empty->update(['status' => 'hidden']);
    visitor(null)->getJson(SHOP.'/categories/empty/products')->assertNotFound();
    visitor(null)->getJson(SHOP.'/categories/unknown/products')->assertNotFound();
});

it('sorts, with sold out products last', function (string $sort, array $names): void {
    onShelf($this->store, 'Old cheap', shelf(), 2000, fields: ['name' => 'Old cheap']);
    onShelf($this->store, 'Sold out', shelf(), 1000, 0);
    $dear = onShelf($this->store, 'Dear', shelf(), 9000);
    $dear->variants()->update(['mrp_paise' => 20000]);
    onShelf($this->store, 'Middle', shelf(), 5000);
    $shop = shopNear($this->store->location, 60);
    listing($shop->vendor, milk('Slow and new'), $shop, 4900, 5);

    expect(($this->names)(['sort' => $sort], place: $this->store->location))->toBe($names);
})->with([
    ['recommended', ['Middle', 'Dear', 'Old cheap', 'Slow and new', 'Sold out']],
    ['price_low', ['Old cheap', 'Slow and new', 'Middle', 'Dear', 'Sold out']],
    ['price_high', ['Dear', 'Middle', 'Slow and new', 'Old cheap', 'Sold out']],
    ['discount', ['Old cheap', 'Dear', 'Slow and new', 'Middle', 'Sold out']],
    ['newest', ['Slow and new', 'Middle', 'Dear', 'Old cheap', 'Sold out']],
]);

it('filters, and counts what each choice would give', function (): void {
    [$farm, $hill] = [Brand::factory()->create(['name' => 'Farm']), Brand::factory()->create(['name' => 'Hill'])];
    $a = onShelf($this->store, 'A', shelf(), 1500, fields: ['brand_id' => $farm->id]);
    $b = onShelf($this->store, 'B', shelf(), 4900, fields: ['brand_id' => $farm->id]);
    $c = onShelf($this->store, 'C', shelf(), 5000, fields: ['brand_id' => $hill->id]);
    foreach ([[$a, 'veg', 'in'], [$b, 'non_veg', 'in'], [$c, 'veg', 'in']] as [$product, $food, $country]) {
        answered($product, 'food_type', $food);
        answered($product, 'country_of_origin', $country);
    }
    $shop = shopNear($this->store->location);
    $d = milk('D', ['brand_id' => $hill->id]);
    listing($shop->vendor, $d, $shop, 4000, 5);
    $place = $this->store->location;
    $menu = fn (array $query = []): array => ($this->page)($query, place: $place)->json('meta.details.filters');
    $counts = fn (array $choices): array => array_column($choices, 'count', array_key_exists('label', $choices[0]) ? 'label' : 'value');

    $all = $menu();
    expect($all['offer'])->toBe(2)->and($all['our_store'])->toBe(3)
        ->and($counts($all['brand']))->toBe(['Farm' => 2, 'Hill' => 2])
        ->and(array_column($all['food_type'], 'count', 'value'))->toEqualCanonicalizing(['veg' => 2, 'non_veg' => 1])
        // One country is shown too.
        ->and(array_column($all['country'], 'count', 'value'))->toBe(['in' => 3])
        ->and(array_sum($counts($all['price'])))->toBe(4);

    expect(($this->names)(['offer' => 1, 'sort' => 'price_low'], place: $place))->toBe(['A', 'D'])
        ->and(($this->names)(['our_store' => 1, 'sort' => 'price_low'], place: $place))->toBe(['A', 'B', 'C'])
        ->and(($this->names)(['food_type' => ['veg'], 'sort' => 'price_low'], place: $place))->toBe(['A', 'C'])
        ->and(($this->names)(['food_type' => ['veg', 'non_veg'], 'brand' => [$farm->id], 'sort' => 'price_low'], place: $place))->toBe(['A', 'B'])
        ->and(($this->names)(['price' => ['0-1999', '5000-'], 'sort' => 'price_low'], place: $place))->toBe(['A', 'C'])
        ->and(($this->names)(['country' => ['in'], 'sort' => 'price_low'], place: $place))->toBe(['A', 'B', 'C']);

    // Counts follow the other filters, not the own one; a picked choice stays with 0.
    $veg = $menu(['food_type' => ['veg']]);
    expect($counts($veg['brand']))->toBe(['Farm' => 1, 'Hill' => 1])->and(array_column($veg['food_type'], 'count', 'value'))->toHaveKey('non_veg');
    $none = ($this->page)(['brand' => [$hill->id], 'food_type' => ['non_veg']], place: $place);
    expect($none->json('data'))->toBe([])->and($none->json('meta.details.category.products'))->toBe(4)
        ->and($counts($none->json('meta.details.filters.brand')))->toBe(['Farm' => 1, 'Hill' => 0]);
});

it('leaves out filters that have nothing to choose', function (): void {
    onShelf($this->store, 'Only', shelf(), 5000);

    expect(($this->page)()->json('meta.details.filters'))
        ->toBe(['offer' => null, 'our_store' => null, 'food_type' => [], 'brand' => [], 'price' => [], 'country' => []]);
});

it('has 24 products per page and keeps the filters in the links', function (): void {
    foreach (range(1, 26) as $number) {
        onShelf($this->store, sprintf('P%02d', $number), shelf(), 4000);
    }

    $first = ($this->page)(['offer' => 1]);
    expect($first->json('data'))->toHaveCount(24)->and($first->json('meta'))->toMatchArray(['total' => 26, 'last_page' => 2, 'current_page' => 1])
        ->and($first->json('links.next'))->toContain('offer=1')->toContain('page=2')
        ->and(($this->names)(['page' => 2]))->toBe(['P02', 'P01'])
        ->and(($this->names)(['page' => 3]))->toBe([])
        ->and(($this->names)(['per_page' => 5, 'page' => 2]))->toBe(['P21', 'P20', 'P19', 'P18', 'P17']);
});

it('shows one card per product with its smallest size in stock', function (): void {
    $product = onShelf($this->store, 'Milk', shelf(), 5000, 0);
    $small = ProductFactory::addPackSize($product, ['size' => 200, 'mrp_paise' => 2000]);
    $large = ProductFactory::addPackSize($product, ['size' => 1, 'unit' => 'kg', 'mrp_paise' => 9000]);
    ProductFactory::addPackSize($product, ['size' => 5, 'unit' => 'kg']);
    stockUp($this->store, $small, 1900, 0);
    stockUp($this->store, $large, 8100);

    $card = ($this->page)()->assertJsonCount(1, 'data')->json('data.0');
    expect($card['shown_size_id'])->toBe($large->id)->and($card['in_stock'])->toBeTrue()
        ->and(array_column($card['sizes'], 'label'))->toBe(['200 g', '500 g', '1 kg'])
        ->and(array_column($card['sizes'], 'in_stock'))->toBe([false, false, true])
        ->and($card['sizes'][2]['mrp_paise'])->toBe(9000)
        ->and($card['sizes'][2]['seller'])->toMatchArray(['vendor_id' => null, 'listing_id' => null, 'name' => 'Indiranagar', 'from_our_store' => true,
            'delivery_minutes' => 15, 'open_now' => true, 'price_paise' => 8100, 'off_percent' => 10, 'unit_price' => ['paise' => 8100, 'per' => 'kg']]);
});

it('checks what the customer sends', function (array $query, string $field): void {
    shelf();
    $errors = catalogErrors(visitor(null)->getJson(SHOP.'/categories/milk/products?'.http_build_query($query)));
    expect(array_keys($errors))->toBe([$field]);
})->with([
    [['sort' => 'best'], 'sort'],
    [['price' => ['10']], 'price.0'],
    [['brand' => ['x']], 'brand.0'],
    [['per_page' => 100], 'per_page'],
    [['page' => 0], 'page'],
]);
