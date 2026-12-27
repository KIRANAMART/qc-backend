<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Pricing\Domain\Models\PriceChange;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Outbox\OutboxMessage;
use Tests\TestCase;

/*
 * Helpers of the Pricing tests. Prices are the real ones here, no stand-ins.
 */

require_once __DIR__.'/catalog.php';
require_once __DIR__.'/products.php';
require_once __DIR__.'/partners.php';
require_once __DIR__.'/listings.php';
require_once __DIR__.'/local-files.php';

const PRICES = '/admin/v1/pricing/prices';

const RULES = '/admin/v1/pricing/rules';

const PRICE_FILES = '/admin/v1/pricing/price-files';

const VENDOR_PRICES = '/vendor/v1/pricing/prices';

function priceCity(): City
{
    return City::query()->where('name', 'Bengaluru')->first() ?? City::factory()->live()->create(['name' => 'Bengaluru', 'code' => 'BLR']);
}

/** A store of Bengaluru, or another city: BLR-01, BLR-02, ... */
function priceStore(?City $city = null): DarkStore
{
    $city ??= priceCity();
    $number = 1 + (int) DarkStore::query()->where('city_id', $city->id)->max('number');

    return DarkStore::factory()->for($city)->create(['number' => $number, 'code' => sprintf('%s-%02d', $city->code, $number)]);
}

/** The first pack size of an active milk with this MRP. */
function packOf(int $mrp = 5000, array $fields = [], string $name = 'Toned milk'): ProductVariant
{
    $size = milk($name, $fields)->variants()->firstOrFail();
    $size->update(['mrp_paise' => $mrp]);

    return $size;
}

function brandWith(string $priceRule, ?int $maxDiscount = null, string $name = 'Sunrise'): Brand
{
    return Brand::factory()->create(['name' => $name, 'price_rule' => $priceRule, 'max_discount_percent' => $maxDiscount]);
}

/** Body of "Set price" for a price that was not changed since the last one. */
function typed(DarkStore $store, ProductVariant $size, array $fields): array
{
    return ['store_id' => $store->id, 'version' => storePrice($store, $size)->version ?? 0, ...$fields];
}

function storePrice(DarkStore $store, ProductVariant $size): ?StorePrice
{
    return StorePrice::query()->where('store_id', $store->id)->where('pack_size_id', $size->id)->first();
}

function setPrice(TestCase $staff, DarkStore $store, ProductVariant $size, int $price, array $fields = []): void
{
    $staff->putJson(PRICES."/{$size->id}", typed($store, $size, ['price_paise' => $price, 'confirm_unusual' => true, ...$fields]))->assertOk();
}

/** Body of a rule: 10% off MRP for everything in all stores, to the paisa. */
function ruleBody(array $fields = []): array
{
    return ['applies_to' => 'all', 'scope_type' => 'all', 'method' => 'off_mrp', 'percent' => 10, 'rounding' => 'none', ...$fields];
}

/** Saves another MRP through the product form, like staff do in the catalog. */
function changeMrp(TestCase $staff, ProductVariant $size, int $mrp): void
{
    Product::query()->whereKey($size->product_id)->update(['status' => 'draft']);
    $product = $staff->getJson("/admin/v1/catalog/products/{$size->product_id}")->assertOk()->json('data');
    $product['pack_sizes'][0]['mrp_paise'] = $mrp;
    $staff->patchJson("/admin/v1/catalog/products/{$size->product_id}", formOf($product))->assertOk();
    Product::query()->whereKey($size->product_id)->update(['status' => 'active']);
}

/** @return list<array<string, mixed>> every change in the price_changed events, oldest first */
function priceEvents(): array
{
    return array_merge(...OutboxMessage::query()->where('type', 'pricing.price_changed.v1')->orderBy('id')->get()->map(fn (OutboxMessage $event): array => $event->payload['changes'])->all());
}

/** @return list<array{0: int|null, 1: int, 2: string}> old, new, source; oldest first */
function priceHistory(?string $packSizeId = null): array
{
    return PriceChange::query()->when($packSizeId !== null, fn ($query) => $query->where('pack_size_id', $packSizeId))->orderBy('changed_at')->orderBy('id')->get()
        ->map(fn (PriceChange $change): array => [$change->old_price_paise, $change->new_price_paise, $change->source->value])->all();
}

/** An active vendor with an owner and one open location. */
function pricingVendor(): VendorLocation
{
    return VendorLocation::factory()->open()->create(['vendor_id' => Vendor::factory()->create(['city_id' => priceCity()->id])->id]);
}

/** Uploads and checks a price file. Returns its id. */
function priceFile(TestCase $staff, array $lines, string $header = 'store_code,sku,selling_price,buying_cost,note'): string
{
    $upload = $staff->postJson(PRICE_FILES, ['file_name' => 'prices.csv', 'size_bytes' => 100])->assertCreated()->json('data');
    test()->call('PUT', $upload['url'], content: implode("\n", [$header, ...$lines]))->assertSuccessful();
    $staff->postJson(PRICE_FILES."/{$upload['id']}/check")->assertOk();

    return $upload['id'];
}
