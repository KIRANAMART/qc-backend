<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Stores\Domain\Models\DarkStore;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
 * Helpers for the stock of vendors (KAN-502). Numbers are typed through the API, as in real life.
 */

require_once __DIR__.'/inventory.php';

const MY_STOCK = '/vendor/v1/inventory/stock';

const MY_LOW_STOCK = '/vendor/v1/inventory/low-stock';

const MY_FILES = '/vendor/v1/inventory/stock-files';

/** A product this vendor sells at this location, without a price and never counted. */
function goods(VendorLocation $place, string $name = 'Toned milk'): VendorListing
{
    return listing($place->vendor, packOf(name: $name)->product, $place);
}

function typeStock(TestCase $vendor, VendorListing $listing, int $onHand, ?int $seen = null, array $fields = []): TestResponse
{
    return $vendor->postJson(MY_STOCK, ['counts' => [['listing_id' => $listing->id, 'on_hand' => $onHand, 'seen_on_hand' => $seen]], ...$fields])->assertOk();
}

function shelfItem(VendorListing $listing): StockItem
{
    return StockItem::query()->where('listing_id', $listing->id)->firstOrFail();
}

/** Like the order module will do it, for goods of vendors too. */
function promise(VendorListing $listing, int $pieces): void
{
    $item = shelfItem($listing);
    DB::transaction(fn () => app(ChangeStock::class)([StockChange::reserve(StockItem::query()->lockForUpdate()->findOrFail($item->id), $pieces)]));
}

/** An order leaves the shelf. */
function packed(StockItem $item, int $pieces, int $freed = 0, int $sign = -1): void
{
    $source = new MovementSource($sign < 0 ? MovementType::Sale : MovementType::Receive, 'order', strtolower((string) Str::ulid()), 'QC-TEST-7', null, 'Ravi Kumar');
    DB::transaction(fn () => app(ChangeStock::class)([StockChange::move(StockItem::query()->lockForUpdate()->findOrFail($item->id), $sign * $pieces, $source, $freed)]));
}

/** Goods of a vendor in one of our stores. Nobody can receive them yet, so the item is made here. */
function goodsInOurStore(VendorListing $listing, DarkStore $store, int $pieces): StockItem
{
    $size = ProductVariant::query()->findOrFail($listing->variant_id);
    $item = StockItem::factory()->create(['store_id' => $store->id, 'city_id' => $store->city_id, 'pack_size_id' => $size->id, 'product_id' => $size->product_id, 'vendor_id' => $listing->vendor_id, 'listing_id' => $listing->id]);
    packed($item, $pieces, sign: 1);

    return $item->refresh();
}

/** @return list<array{0: string, 1: int, 2: int, 3: string|null}> type, pieces, balance, who; oldest first */
function ledgerOf(StockItem $item): array
{
    return StockMovement::query()->where('stock_item_id', $item->id)->orderBy('seq')->get()->map(fn (StockMovement $line): array => [$line->type->value, $line->quantity, $line->balance_after, $line->actor_name])->all();
}

/** The row of the stock list. */
function stockRow(TestCase $vendor, VendorListing $listing): array
{
    return $vendor->getJson(MY_STOCK."?listing_id={$listing->id}")->assertOk()->assertJsonCount(1, 'data')->json('data.0');
}

function stockUpload(TestCase $vendor, VendorLocation $place, string $contents): string
{
    $upload = $vendor->postJson(MY_FILES, ['location_id' => $place->id, 'file_name' => 'shelf.csv', 'size_bytes' => 100])->assertCreated()->json('data');
    test()->call('PUT', $upload['url'], content: $contents)->assertSuccessful();

    return $upload['id'];
}

/** Uploads and checks a stock file. Returns its id. */
function stockFile(TestCase $vendor, VendorLocation $place, array $lines, string $header = 'sku,stock,stock_now,sold_out,low_at,location'): string
{
    $id = stockUpload($vendor, $place, implode("\n", [$header, ...$lines]));
    $vendor->postJson(MY_FILES."/{$id}/check")->assertOk();

    return $id;
}

function skuOf(VendorListing $listing): string
{
    return (string) ProductVariant::query()->whereKey($listing->variant_id)->value('sku');
}
