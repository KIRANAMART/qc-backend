<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Support\Geo\GeoPoint;
use Carbon\CarbonImmutable;
use Database\Factories\ProductFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-411 (CAT-B5.2): GET /customer/v1/catalog/products/{product}
 */

require_once __DIR__.'/../../Support/shop.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Kolkata'));
    config(['catalog.shop.range_seconds' => 0, 'stores.main_store' => '']);
    listingNumbers();
    storeGoods();
    $this->store = ourStore();
    $this->here = $this->store->location;
    $this->show = fn (string $product, ?GeoPoint $place = null): array => visitor($place ?? $this->here)->getJson(SHOP."/products/{$product}")->assertOk()->json('data');
    $this->sellers = fn (string $product): array => array_column(($this->show)($product)['sizes'][0]['sellers'], 'name');
});

it('shows the product with its label, details and photos, by id and by number', function (): void {
    $product = onShelf($this->store, 'Toned milk', shelf(), fields: ['description' => 'Pasteurised.', 'label_role' => 'manufacturer', 'label_maker' => 'Test Dairy, Pune',
        'label_fssai' => '10012011000123']);
    answered($product, 'storage', 'chilled');
    answered($product, 'food_type', 'veg');
    $product->images()->create(['image_id' => Image::factory()->create(['alt_text' => 'A pouch'])->id, 'position' => 1]);
    $product->images()->create(['image_id' => Image::factory()->create()->id, 'position' => 2, 'variant_id' => $product->variants()->firstOrFail()->id]);

    $page = ($this->show)($product->id);
    expect($page)->toMatchArray(['id' => $product->id, 'number' => $product->displayNumber(), 'availability' => 'in_stock', 'food_type' => 'veg', 'medicine' => false,
        'description' => 'Pasteurised.', 'similar' => [], 'category_path' => [['name' => 'All Milk', 'slug' => 'all-milk'], ['name' => 'Milk', 'slug' => 'milk']]])
        ->and($page['slug'])->toBe('toned-milk-'.strtolower($product->displayNumber()))
        ->and($page['label'])->toMatchArray(['role' => 'manufacturer', 'maker' => 'Test Dairy, Pune', 'fssai' => '10012011000123'])
        ->and(array_column($page['details'], 'display', 'code'))->toHaveKey('storage')
        ->and($page['images'])->toHaveCount(2)->and($page['images'][0]['size_id'])->toBeNull()->and($page['images'][0]['image']['alt_text'])->toBe('A pouch')
        ->and($page['images'][1]['size_id'])->toBe($product->variants()->firstOrFail()->id)
        ->and(($this->show)(strtolower($product->displayNumber()))['id'])->toBe($product->id)
        // Nothing that is only for staff.
        ->and(json_encode($page))->not->toContain('sku')->not->toContain('barcode')->not->toContain('tax_class')->not->toContain('"stock"');
});

it('makes the fastest seller that can sell now the default, and lists the others', function (): void {
    $milk = milk();
    $listings = [];
    foreach ([['Slow and cheap', 60, 2000, 5], ['Fast', 15, 4900, 5], ['Fast and cheaper', 15, 4800, 5], ['Sold out', 15, 1000, 0]] as [$name, $minutes, $price, $stock]) {
        $shop = shopNear($this->here, $minutes, ['shop_name' => $name]);
        $listings[$name] = listing($shop->vendor, $milk, $shop, $price, $stock);
    }
    stockUp($this->store, $milk, 4850);

    // Our store takes 15 minutes too.
    $size = ($this->show)($milk->id)['sizes'][0];
    expect($size['seller'])->toMatchArray(['name' => 'Fast and cheaper', 'listing_id' => $listings['Fast and cheaper']->id, 'price_paise' => 4800, 'delivery_minutes' => 15, 'from_our_store' => false])
        ->and(array_column($size['sellers'], 'name'))->toBe(['Fast and cheaper', 'Indiranagar', 'Fast', 'Slow and cheap']);
});

it('puts a closed seller behind an open one, and our store before a vendor that is equal', function (): void {
    $milk = milk();
    stockUp($this->store, $milk, 4500);
    $shop = shopNear($this->here, 15, ['shop_name' => 'Vendor']);
    listing($shop->vendor, $milk, $shop, 4500, 5);
    expect(($this->sellers)($milk->id))->toBe(['Indiranagar', 'Vendor']);

    // The vendor closes at 22:00, we at midnight.
    stockUp($this->store, $milk, 4600);
    expect(($this->sellers)($milk->id))->toBe(['Vendor', 'Indiranagar']);
    $this->travelTo(CarbonImmutable::parse('2026-12-21 23:00', 'Asia/Kolkata'));
    expect(($this->sellers)($milk->id))->toBe(['Indiranagar', 'Vendor']);

    // At night nobody sells, and the page still shows price and next opening.
    $this->travelTo(CarbonImmutable::parse('2026-12-22 02:00', 'Asia/Kolkata'));
    $page = ($this->show)($milk->id);
    expect($page['availability'])->toBe('in_stock')->and($page['sizes'][0]['seller'])->toMatchArray(['name' => 'Indiranagar', 'open_now' => false, 'delivery_minutes' => null])
        ->and($page['place']['store']['open_now'])->toBeFalse()->and($page['place']['next_opening_at'])->toStartWith('2026-12-22T06:00');
});

it('counts a vendor with two shops as one seller, and vendors in our store as ours', function (): void {
    $milk = milk();
    $near = shopNear($this->here, 20, ['shop_name' => 'Two shops']);
    $far = shopNear($this->here, 50);
    $far->update(['vendor_id' => $near->vendor_id]);
    listing($near->vendor, $milk, $near, 4800, 5);
    listing($near->vendor, $milk, $far->refresh(), 4000, 5);
    $inside = Vendor::factory()->create(['shop_name' => 'In our store', 'delivery_mode' => DeliveryMode::DarkStoreStock, 'city_id' => $this->store->city_id]);
    listing($inside, $milk, null, 4900, 5);

    $sellers = ($this->show)($milk->id)['sizes'][0]['sellers'];
    expect(array_column($sellers, 'price_paise', 'name'))->toBe(['In our store' => 4900, 'Two shops' => 4800])
        ->and(array_column($sellers, 'from_our_store'))->toBe([true, false]);
});

it('tells sold out and not sold here apart, and hides drafts and hidden products', function (): void {
    $product = onShelf($this->store, 'Milk', shelf(), 4000, 0);
    $page = ($this->show)($product->id);
    expect($page['availability'])->toBe('sold_out')->and($page['sizes'][0]['seller']['price_paise'])->toBe(4000)->and($page['sizes'][0]['sellers'])->toBe([]);

    $elsewhere = ourStore(['location' => new GeoPoint(12.97, 77.75)]);
    expect(($this->show)($product->id, $elsewhere->location))->toMatchArray(['availability' => 'not_sold_here', 'in_stock' => false, 'sizes' => [], 'shown_size_id' => null, 'name' => 'Milk']);

    foreach (['hidden', 'draft'] as $status) {
        $product->update(['status' => $status]);
        visitor($this->here)->getJson(SHOP."/products/{$product->id}")->assertNotFound();
    }
    $product->update(['status' => 'active']);
    Category::query()->whereNull('parent_id')->update(['status' => 'hidden']);
    visitor($this->here)->getJson(SHOP."/products/{$product->id}")->assertNotFound();
    visitor($this->here)->getJson(SHOP.'/products/PR-999999999')->assertNotFound();
});

it('gives no MRP and no label for loose items', function (): void {
    $product = onShelf($this->store, 'Onion', shelf('Onion'), 4000, fields: ['sold_as' => 'loose']);
    $page = ($this->show)($product->id);

    expect($page['label'])->toBeNull()->and($page['sizes'][0]['mrp_paise'])->toBeNull()->and($page['sizes'][0]['seller']['off_percent'])->toBe(0)
        ->and($page['sizes'][0]['seller']['unit_price'])->toBe(['paise' => 800, 'per' => '100 g']);
});

it('suggests similar products in stock, the closest price of the same category first', function (): void {
    $milk = onShelf($this->store, 'Milk', shelf(), 4000);
    onShelf($this->store, 'Dear', shelf(), 5000);
    onShelf($this->store, 'Close', shelf(), 4100);
    onShelf($this->store, 'Gone', shelf(), 4000, 0);
    expect(($this->show)($milk->id)['similar'])->toBe([]);

    $curd = Category::factory()->create(['name' => 'Curd', 'parent_id' => shelf()->parent_id]);
    onShelf($this->store, 'Curd', $curd, 4000);
    onShelf($this->store, 'Curd 2', $curd, 4500);
    expect(array_column(($this->show)($milk->id)['similar'], 'name'))->toBe(['Close', 'Dear', 'Curd', 'Curd 2']);
});

it('never suggests other medicines', function (): void {
    $shelf = shelf('Drops', 'basic_medicines', false);
    foreach (range(1, 6) as $number) {
        $product = onShelf($this->store, "Drops {$number}", $shelf);
    }

    expect(($this->show)($product->id))->toMatchArray(['medicine' => true, 'similar' => []]);
});

it('shows only sizes that are on sale', function (): void {
    $product = onShelf($this->store, 'Milk', shelf());
    $hidden = ProductFactory::addPackSize($product, ['size' => 1, 'unit' => 'kg', 'status' => 'hidden']);
    stockUp($this->store, $hidden);

    expect(array_column(($this->show)($product->id)['sizes'], 'label'))->toBe(['500 g']);
});
