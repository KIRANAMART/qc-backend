<?php

declare(strict_types=1);

use App\Modules\Catalog\Contracts\StoreGoods\FindsStorePrices;
use App\Modules\Catalog\Contracts\StoreGoods\FindsStoreStock;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Geo\GeoPoint;
use Tests\TestCase;

/*
 * Helpers of the customer shop tests. Pricing (KAN-83) and Inventory (KAN-84) are stand-ins here.
 */

require_once __DIR__.'/catalog.php';
require_once __DIR__.'/products.php';
require_once __DIR__.'/partners.php';
require_once __DIR__.'/listings.php';

const SHOP = '/customer/v1/catalog';

function liveBengaluru(): City
{
    return City::query()->where('name', 'Bengaluru')->first() ?? City::factory()->live()->create(['name' => 'Bengaluru']);
}

/** Our store in Indiranagar (later ones get another name), open 06:00 to midnight, serving 2 km around its pin. */
function ourStore(array $fields = []): DarkStore
{
    $city = liveBengaluru();
    $first = DarkStore::query()->where('city_id', $city->id)->doesntExist();

    return DarkStore::factory()->for($city)->open()->servingWithin(2)->openDaily()->create($fields + ($first ? ['name' => 'Indiranagar'] : []));
}

/** Stand-in for our own prices and stock: store id => pack size id => number. */
function storeGoods(): object
{
    if (! app()->bound('test.store-goods')) {
        $goods = new class
        {
            /** @var array<string, array<string, int>> */
            public array $prices = [];

            /** @var array<string, array<string, int>> */
            public array $stock = [];
        };
        app()->instance('test.store-goods', $goods);
        $part = fn (string $name): object => new class($goods, $name) implements FindsStorePrices, FindsStoreStock
        {
            public function __construct(private object $goods, private string $name) {}

            public function of(string $storeId, array $packSizeIds): array
            {
                return array_intersect_key($this->goods->{$this->name}[$storeId] ?? [], array_flip($packSizeIds));
            }
        };
        app()->instance(FindsStorePrices::class, $part('prices'));
        app()->instance(FindsStoreStock::class, $part('stock'));
    }

    return app('test.store-goods');
}

/** Puts a pack size (the first one of a product) on the shelf of our store. */
function stockUp(DarkStore $store, Product|ProductVariant $item, int $price = 4000, int $stock = 5): void
{
    $size = $item instanceof Product ? $item->variants()->orderBy('position')->firstOrFail() : $item;
    storeGoods()->prices[$store->id][$size->id] = $price;
    storeGoods()->stock[$store->id][$size->id] = $stock;
}

/** An active product of 500 g with MRP 50 rupees that our store has. */
function onShelf(DarkStore $store, string $name, Category $category, int $price = 4000, int $stock = 5, array $fields = []): Product
{
    $product = Product::factory()->create(['name' => $name, 'category_id' => $category->id, ...$fields]);
    stockUp($store, $product, $price, $stock);

    return $product;
}

/** Answers an attribute with one of its choices, or a text. */
function answered(Product $product, string $attribute, string $code): void
{
    $record = Attribute::query()->with('values')->where('code', $attribute)->firstOrFail();
    $product->answers()->create(['attribute_id' => $record->id, 'value_id' => $record->values->firstWhere('code', $code)->id]);
}

/** A shop of a new vendor that delivers near this point itself (07:00 to 22:00). */
function shopNear(GeoPoint $pin, int $minutes = 45, array $vendor = []): VendorLocation
{
    return VendorLocation::factory()->open()->create([
        'vendor_id' => Vendor::factory()->create(['city_id' => liveBengaluru()->id, ...$vendor])->id, 'location' => $pin, 'delivery_minutes' => $minutes,
    ]);
}

/** A customer at this place; null = no place given yet. */
function visitor(?GeoPoint $place): TestCase
{
    test()->flushHeaders();

    return test()->withHeaders($place === null ? [] : ['X-Delivery-Location' => "{$place->latitude},{$place->longitude}"]);
}
