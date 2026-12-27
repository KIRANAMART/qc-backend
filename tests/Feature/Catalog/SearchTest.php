<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Support\Geo\GeoPoint;
use Carbon\CarbonImmutable;
use Database\Factories\ProductFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/*
 * KAN-413 (CAT-B6.2): GET /customer/v1/catalog/search. Words, spelling and Hindi words of KAN-412 too.
 */

require_once __DIR__.'/../../Support/shop.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Kolkata'));
    config(['catalog.shop.range_seconds' => 0, 'stores.main_store' => '']);
    listingNumbers();
    storeGoods();
    $this->store = ourStore();
    $this->search = fn (string $text, array $more = [], ?GeoPoint $place = null): TestResponse => visitor($place ?? $this->store->location)
        ->getJson(SHOP.'/search?'.http_build_query(['q' => $text, ...$more]))->assertOk();
    $this->names = fn (string $text, array $more = []): array => searchNames(['q' => $text, ...$more], $this->store->location);
});

/** The shelf of most tests here. */
function groceries(): void
{
    $store = test()->store;
    $vegetables = shelf('Vegetables', 'grocery');
    foreach (['Tomato', 'Cherry Tomato', 'Potato', 'Baby Potatoes', 'Sweet Potato', 'Onion'] as $name) {
        onShelf($store, $name, $vegetables);
    }
    $sauces = shelf('Sauces', 'grocery');
    onShelf($store, 'Tomato Ketchup', $sauces);
    searchable();
}

it('finds tomato for a misspelled word and says so', function (string $typed): void {
    groceries();
    $page = ($this->search)($typed);

    expect(array_column($page->json('data'), 'name'))->toBe(['Tomato', 'Tomato Ketchup', 'Cherry Tomato'])
        ->and($page->json('meta.details.outcome'))->toBe('corrected')
        ->and($page->json('meta.details.searched_for'))->toStartWith('tomato');
})->with(['tomoto', 'tmato', 'tomatto', 'TOMOTO', 'tamato']);

it('finds potato for aloo, and not sweet potato', function (string $typed): void {
    groceries();
    $page = ($this->search)($typed);

    expect(array_column($page->json('data'), 'name'))->toBe(['Potato', 'Baby Potatoes'])
        ->and($page->json('meta.details.outcome'))->toBe('found')
        ->and($page->json('meta.details.meanings'))->toBe([['word' => $typed, 'means' => 'potato']]);
})->with(['aloo', 'alu']);

it('finds other Hindi words, also with a typing error or next to an English word', function (): void {
    onShelf($this->store, 'Toned Milk', shelf());
    onShelf($this->store, 'Green Capsicum', shelf('Vegetables'));
    onShelf($this->store, 'Onion', shelf('Vegetables'));
    searchable();

    expect(($this->names)('doodh'))->toBe(['Toned Milk'])
        ->and(($this->names)('toned doodh'))->toBe(['Toned Milk'])
        ->and(($this->names)('shimla mirch'))->toBe(['Green Capsicum'])
        ->and(($this->names)('pyaaz'))->toBe(['Onion'])
        ->and(($this->names)('dooodh'))->toBe(['Toned Milk'])
        // The English word alone says nothing about Hindi.
        ->and(($this->search)('milk')->json('meta.details.meanings'))->toBe([]);
});

it('needs all words, in name, brand and category, in any order and form', function (): void {
    $amul = Brand::factory()->create(['name' => 'Amul']);
    onShelf($this->store, 'Toned Milk', shelf(), fields: ['brand_id' => $amul->id]);
    onShelf($this->store, 'Slim Milk', shelf());
    onShelf($this->store, 'Good Day', shelf('Biscuits'));
    onShelf($this->store, "Lay's Chips", shelf('Chips'));
    onShelf($this->store, 'All Out', shelf('Insects'));
    searchable();

    expect(($this->names)('milk amul'))->toBe(['Toned Milk'])
        ->and(($this->names)('Milks'))->toBe(['Slim Milk', 'Toned Milk'])
        ->and(($this->names)('biscuit'))->toBe(['Good Day'])
        ->and(($this->names)('lays'))->toBe(["Lay's Chips"])
        ->and(($this->names)('all out'))->toBe(['All Out'])
        // The start of a word, when no whole word fits.
        ->and(($this->names)('biscu'))->toBe(['Good Day'])
        ->and(($this->names)('amul chips'))->toBe([]);
});

it('sorts by fit, with sold out products last', function (): void {
    $brand = Brand::factory()->create(['name' => 'Curd House']);
    $curds = shelf('Curd');
    onShelf($this->store, 'Curd', $curds, stock: 0);
    onShelf($this->store, 'Lassi', $curds, 1000);
    onShelf($this->store, 'Raita', shelf('Salads'), 2000, fields: ['brand_id' => $brand->id]);
    onShelf($this->store, 'Greek Curd', $curds, 3000);
    onShelf($this->store, 'Curd Light', $curds, 4000);
    searchable();

    expect(($this->names)('curd'))->toBe(['Curd Light', 'Greek Curd', 'Raita', 'Lassi', 'Curd'])
        ->and(($this->names)('curd', ['sort' => 'price_low']))->toBe(['Lassi', 'Raita', 'Greek Curd', 'Curd Light', 'Curd'])
        ->and(($this->names)('curd', ['sort' => 'price_high']))->toBe(['Curd Light', 'Greek Curd', 'Raita', 'Lassi', 'Curd']);
});

it('shows the thing itself before products made with it', function (string $typed, array $names): void {
    foreach ([
        // The newest comes first among equals, so the right ones are the oldest here.
        'Cow milk' => 'Cow milk', 'Banana, robusta' => 'Everyday fruits', 'Cumin seeds (jeera)' => 'Whole spices', 'Iodised salt' => 'Salt and sugar',
        'White eggs' => 'Eggs', 'Milk chocolate bar' => 'Chocolates', 'Banana chips, pepper' => 'Chips', 'Jeera soda' => 'Soft drinks',
        'Salt and vinegar chips' => 'Chips', 'Soap and brush' => 'Cleaning',
    ] as $name => $category) {
        onShelf($this->store, $name, shelf($category));
        $this->travel(1)->minutes();
    }
    searchable();

    expect(($this->names)($typed))->toBe($names);
})->with([
    'in name and category' => ['doodh', ['Cow milk', 'Milk chocolate bar']],
    'before the comma' => ['kela', ['Banana, robusta', 'Banana chips, pepper']],
    'in brackets' => ['jeera', ['Cumin seeds (jeera)', 'Jeera soda']],
    'one of two things in the category' => ['namak', ['Iodised salt', 'Salt and vinegar chips']],
    // Without its English ending "ande" is "and".
    'not every product with "and"' => ['ande', ['White eggs']],
]);

it('puts the typed size on the card', function (): void {
    $atta = onShelf($this->store, 'Chakki Atta', shelf('Atta'), 6000);
    $big = ProductFactory::addPackSize($atta, ['size' => 10, 'unit' => 'kg', 'mrp_paise' => 50000]);
    stockUp($this->store, $big, 40000, 0);
    onShelf($this->store, 'Small Atta', shelf('Atta'), 5000);
    searchable();

    $page = ($this->search)('atta 10kg');
    expect(array_column($page->json('data'), 'name'))->toBe(['Chakki Atta'])
        ->and($page->json('data.0.shown_size_id'))->toBe($big->id)
        // Another size is in stock.
        ->and($page->json('data.0.in_stock'))->toBeTrue()
        ->and($page->json('meta.details.size'))->toBe(['label' => '10 kg', 'found' => true])
        ->and(($this->search)('atta 10000 g')->json('data.0.shown_size_id'))->toBe($big->id)
        ->and(($this->search)('10 kg')->json('meta.total'))->toBe(1)
        ->and(($this->search)('3 kg')->json('meta.details.outcome'))->toBe('nothing');

    $page = ($this->search)('atta 3 kg');
    expect(array_column($page->json('data'), 'name'))->toEqualCanonicalizing(['Chakki Atta', 'Small Atta'])
        ->and($page->json('meta.details.size'))->toBe(['label' => '3 kg', 'found' => false]);
});

it('asks when it is not sure', function (): void {
    onShelf($this->store, 'Red Paneer', shelf('Paneer'));
    onShelf($this->store, 'Brown Bread', shelf('Bread'));
    searchable();
    $page = ($this->search)('bred');
    expect($page->json('data'))->toBe([])->and($page->json('meta.details.outcome'))->toBe('did_you_mean')
        ->and($page->json('meta.details.did_you_mean'))->toEqualCanonicalizing(['bread', 'red']);

    // Only one of two wrong words is known.
    expect(($this->search)('panner zzzzzz')->json('meta.details'))->toMatchArray(['outcome' => 'did_you_mean', 'did_you_mean' => ['paneer']]);
    $nothing = ($this->search)('dragon jam');
    expect($nothing->json('data'))->toBe([])->and($nothing->json('meta.details'))
        ->toMatchArray(['outcome' => 'nothing', 'did_you_mean' => [], 'more' => null, 'products' => 0]);
});

it('only finds products sold at the place, and says when we sell it elsewhere', function (): void {
    $drinks = shelf('Plant drinks');
    foreach (['Oat', 'Almond', 'Rice', 'Coconut'] as $name) {
        onShelf($this->store, "{$name} drink", $drinks);
    }
    $far = ourStore(['name' => 'Whitefield', 'location' => new GeoPoint(12.97, 77.75)]);
    onShelf($far, 'Soy drink', $drinks);
    $shop = shopNear($far->location);
    listing($shop->vendor, milk('Vendor soy'), $shop, 2700, 5);
    searchable();

    $page = ($this->search)('soy drink');
    expect($page->json('data'))->toBe([])->and($page->json('meta.details.outcome'))->toBe('not_sold_here')
        ->and($page->json('meta.details.more.reason'))->toBe('similar')
        ->and($page->json('meta.details.more.products'))->toHaveCount(4)
        ->and(searchNames(['q' => 'soy'], $far->location))->toEqualCanonicalizing(['Soy drink', 'Vendor soy'])
        // Without a place: the main store.
        ->and(visitor(null)->getJson(SHOP.'/search?q=oat')->assertOk()->json('meta.details.place.kind'))->toBe('main_store');
});

it('never shows hidden products, brands and categories', function (string $what): void {
    $brand = Brand::factory()->create();
    $category = Category::factory()->below(Category::factory()->create())->create(['name' => 'Things']);
    $product = onShelf($this->store, 'Secret', $category, fields: ['brand_id' => $brand->id]);
    searchable();
    expect(($this->names)('secret'))->toBe(['Secret']);

    // Straight in the database, so the search row is still there.
    ['product' => $product, 'brand' => $brand, 'category' => $category][$what]->update(['status' => 'hidden']);
    expect(($this->search)('secret')->json('meta.details.outcome'))->toBe('nothing');
})->with(['product', 'brand', 'category']);

it('adds products below few or sold out results', function (): void {
    $dairy = shelf();
    foreach (['Oat', 'Almond', 'Rice', 'Coconut'] as $name) {
        onShelf($this->store, "{$name} drink", $dairy);
    }
    $lassi = onShelf($this->store, 'Lassi', $dairy);
    searchable();

    $more = ($this->search)('lassi')->json('meta.details.more');
    expect($more['reason'])->toBe('same_category')->and($more['category']['name'])->toBe('Milk')
        ->and(array_column($more['products'], 'name'))->toHaveCount(4)->not->toContain('Lassi')
        // Not next to filters, and not when there are enough results.
        ->and(($this->search)('lassi', ['offer' => 1])->json('meta.details.more'))->toBeNull()
        ->and(($this->search)('milk')->json('meta.details.more'))->toBeNull();

    stockUp($this->store, $lassi, 4000, 0);
    expect(($this->search)('lassi')->json('meta.details.more.reason'))->toBe('in_stock');
});

it('never puts products next to a medicine', function (): void {
    $medicines = shelf('Pain', 'basic_medicines', false);
    foreach (['Balm', 'Spray', 'Gel', 'Patch', 'Tablet'] as $name) {
        onShelf($this->store, $name, $medicines);
    }
    searchable();

    expect(($this->names)('tablet'))->toBe(['Tablet'])->and(($this->search)('tablet')->json('meta.details.more'))->toBeNull();
});

it('filters, also by category, and counts like the category page', function (): void {
    groceries();
    $page = ($this->search)('tomato');
    expect($page->json('meta.details.filters.category'))->toBe([
        ['value' => 'vegetables', 'label' => 'Vegetables', 'count' => 2],
        ['value' => 'sauces', 'label' => 'Sauces', 'count' => 1],
    ]);

    $page = ($this->search)('tomato', ['category' => ['sauces']]);
    expect(array_column($page->json('data'), 'name'))->toBe(['Tomato Ketchup'])
        ->and($page->json('meta.details.products'))->toBe(3)
        ->and(array_column($page->json('meta.details.filters.category'), 'count'))->toBe([2, 1])
        ->and(($this->names)('tomato', ['category' => ['unknown']]))->toBe([])
        ->and(($this->names)('tomato', ['price' => ['0-100']]))->toBe([]);
});

it('gives pages and keeps the words in their links', function (): void {
    groceries();
    $page = ($this->search)('tomato', ['per_page' => 2, 'page' => 2]);

    expect($page->json('data'))->toHaveCount(1)->and($page->json('meta.total'))->toBe(3)->and($page->json('links.prev'))->toContain('q=tomato');
});

it('refuses short, long and strange words, and survives signs', function (): void {
    foreach (['', 'a', ' a ', '!!', str_repeat('a', 81)] as $text) {
        visitor(null)->getJson(SHOP.'/search?'.http_build_query(['q' => $text]))->assertStatus(400)->assertJsonPath('code', 'VALIDATION_FAILED');
        visitor(null)->getJson(SHOP.'/search/suggestions?'.http_build_query(['q' => $text]))->assertStatus(400);
    }
    visitor(null)->getJson(SHOP.'/search?q[]=milk')->assertStatus(400);
    foreach (["milk' | 'x", 'a:* & !b\\', '%__', 'आलू', '🥛 milk', "o'neil's (x) <-> y"] as $text) {
        visitor(null)->getJson(SHOP.'/search?'.http_build_query(['q' => $text]))->assertStatus(preg_match('/[a-z]|\p{L}/u', $text) === 1 ? 200 : 400);
    }
});

it('counts searches without anything about the customer', function (): void {
    groceries();
    foreach (['1.1.1.1', '1.1.1.1', '2.2.2.2'] as $ip) {
        $this->withServerVariables(['REMOTE_ADDR' => $ip]);
        ($this->search)('Tomoto');
    }
    ($this->search)('dragon jam');
    // Not counted: page 2, filters, no place, and what may be a phone number.
    ($this->search)('onion', ['page' => 2]);
    ($this->search)('onion', ['offer' => 1]);
    visitor(null)->getJson(SHOP.'/search?q=onion')->assertOk();
    ($this->search)('call 9876543210');

    $counts = DB::table('catalog.search_counts')->orderBy('words')->get()->map(fn (object $row): array => (array) $row)->all();
    expect($counts)->toBe([
        ['store_id' => $this->store->id, 'day' => '2026-12-21', 'words' => 'dragon jam', 'searches' => 1, 'visitors' => 1, 'without_result' => 1],
        ['store_id' => $this->store->id, 'day' => '2026-12-21', 'words' => 'tomato', 'searches' => 3, 'visitors' => 2, 'without_result' => 0],
    ]);
});
