<?php

declare(strict_types=1);

use App\Modules\Catalog\Contracts\StoreGoods\FindsStoreStock;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-500 / KAN-529: stock levels and reorder levels under /admin/v1/inventory/stock.
 */

require_once __DIR__.'/../../Support/inventory.php';

uses(RefreshDatabase::class);

it('needs a signed-in staff member with the permission of each endpoint', function (): void {
    $store = priceStore();
    $item = stockWith($store, packOf());
    adjust(stockStaff('admin'), $item, 'damaged', 1)->assertCreated();
    [$adjustment, $movement] = [stockStaff('admin')->getJson(ADJUSTMENTS)->json('data.0.id'), stockStaff('admin')->getJson(MOVEMENTS."?store_id={$store->id}")->json('data.0.id')];
    $count = startCount(stockStaff('admin'), $store, packOf(name: 'Curd'));
    $line = array_values(countLines(stockStaff('admin'), $count))[0];
    $endpoints = [
        'overview.view' => [['GET', STOCK."?store_id={$store->id}"], ['GET', STOCK."/{$item->id}"], ['GET', STOCK."/{$item->id}/reserved"]],
        'overview.edit' => [['PUT', LEVELS], ['PUT', STOCK."/{$item->id}/reorder-level"], ['POST', STOCK."/{$item->id}/stop-keeping"]],
        'alerts.view' => [['GET', LOW_STOCK]],
        'ledger.view' => [['GET', MOVEMENTS."?store_id={$store->id}"], ['GET', MOVEMENTS."/{$movement}"]],
        'adjustments.view' => [['GET', ADJUSTMENTS], ['GET', ADJUSTMENTS."/{$adjustment}"]],
        'adjustments.create' => [['POST', ADJUSTMENTS], ['POST', ADJUSTMENTS."/{$adjustment}/reverse"]],
        'adjustments.approve' => [['POST', ADJUSTMENTS."/{$adjustment}/approve"], ['POST', ADJUSTMENTS."/{$adjustment}/reject"]],
        'audits.view' => [['GET', COUNTS], ['GET', COUNTS."/{$count}"], ['GET', COUNTS."/{$count}/lines"]],
        'audits.create' => [['POST', COUNTS], ['GET', COUNTS.'/size']],
        'audits.edit' => [['POST', COUNTS."/{$count}/lines"], ['PUT', COUNTS."/{$count}/lines/{$line}"], ['POST', COUNTS."/{$count}/finish"], ['POST', COUNTS."/{$count}/cancel"]],
        'audits.approve' => [['POST', COUNTS."/{$count}/approve"], ['POST', COUNTS."/{$count}/reject"]],
    ];
    app('auth')->forgetGuards();
    $this->withHeaders(['Authorization' => '']);
    foreach ($endpoints as $some) {
        foreach ($some as [$method, $url]) {
            $this->json($method, $url)->assertUnauthorized();
        }
    }
    foreach (array_keys($endpoints) as $permission) {
        $others = array_values(array_diff(array_keys($endpoints), [$permission]));
        // An action includes "view" of the same page, so only the others are checked.
        $staff = stockStaff(array_map(fn (string $other): string => "inventory.{$other}", array_values(array_filter($others, fn (string $other): bool => ! str_ends_with($permission, '.view') || explode('.', $other)[0] !== explode('.', $permission)[0]))));
        foreach ($endpoints[$permission] as [$method, $url]) {
            expect($staff->json($method, $url)->status())->toBe(403, "{$method} {$url}");
        }
    }
});

it('shows nothing of stores outside the scope', function (): void {
    $other = priceStore(City::factory()->live()->create(['name' => 'Delhi', 'code' => 'DEL']));
    $mine = priceStore();
    [$item, $own] = [stockWith($other, packOf(), 0, 5), stockWith($mine, packOf(name: 'Curd'), 0, 5)];
    $boss = stockStaff('admin');
    adjust($boss, $item, 'found', 3)->assertCreated();
    [$adjustment, $movement] = [$boss->getJson(ADJUSTMENTS)->json('data.0.id'), $boss->getJson(MOVEMENTS."?store_id={$other->id}")->json('data.0.id')];
    $count = startCount($boss, $other, packOf(name: 'Paneer'));

    foreach ([stockStaff('city_head', $mine->city), stockStaff('store_manager', $mine)] as $staff) {
        foreach ([STOCK."?store_id={$other->id}", STOCK."/{$item->id}", STOCK."/{$item->id}/reserved", MOVEMENTS."?store_id={$other->id}", MOVEMENTS."/{$movement}",
            ADJUSTMENTS."?store_id={$other->id}", ADJUSTMENTS."/{$adjustment}", LOW_STOCK."?store_id={$other->id}", COUNTS."?store_id={$other->id}", COUNTS."/{$count}",
            COUNTS."/{$count}/lines", COUNTS."/size?store_id={$other->id}&scope=store"] as $url) {
            expect($staff->getJson($url)->status())->toBe(404, $url);
        }
        adjust($staff, $item, 'found', 1)->assertNotFound();
        $staff->postJson(COUNTS, ['store_id' => $other->id, 'scope' => 'store'])->assertNotFound();
        $staff->putJson(LEVELS, ['store_id' => $mine->id, 'levels' => [['stock_item_id' => $item->id, 'reorder_level' => 1, 'version' => 1]]])->assertNotFound();
        expect($staff->getJson(LOW_STOCK)->json('data.*.stock_item.id'))->toBe([$own->id])
            ->and($staff->getJson(ADJUSTMENTS)->json('data'))->toBe([])->and($staff->getJson(COUNTS)->json('data'))->toBe([]);
    }
});

it('lists what the store keeps, with counts for the tabs', function (): void {
    $this->freezeSecond();
    $store = priceStore();
    [$atta, $bread, $curd, $dal] = [packOf(name: 'Atta'), packOf(name: 'Bread'), packOf(name: 'Curd'), packOf(name: 'Dal')];
    stockWith($store, $atta, 20, 5);
    stockWith($store, $bread, 6, 5, reserved: 1);
    stockWith($store, $curd, 0);
    stockWith($store, $dal, 0)->update(['kept' => false]);
    stockWith(priceStore(), $dal, 9);
    $curd->product->update(['status' => 'hidden']);
    $staff = stockStaff('admin');

    $list = $staff->getJson(STOCK."?store_id={$store->id}")->assertOk()
        ->assertJsonPath('meta.status_counts', ['all' => 3, 'low' => 1, 'out' => 1, 'no_level' => 1])->assertJsonPath('meta.total', 3)
        ->assertJsonPath('data.1.on_hand', 6)->assertJsonPath('data.1.reserved', 1)->assertJsonPath('data.1.available', 5)->assertJsonPath('data.1.status', 'low')
        ->assertJsonPath('data.0.status', 'in_stock')->assertJsonPath('data.2.status', 'out')->assertJsonPath('data.2.pack_size.active', false)
        ->assertJsonPath('data.0.store.code', $store->code);
    expect($list->json('data.*.pack_size.product.name'))->toBe(['Atta', 'Bread', 'Curd']);

    $names = fn (string $query): array => $staff->getJson(STOCK."?store_id={$store->id}&{$query}")->assertOk()->json('data.*.pack_size.product.name');
    expect($names('status=low'))->toBe(['Bread'])->and($names('status=out'))->toBe(['Curd'])->and($names('status=no_level'))->toBe(['Curd'])
        ->and($names('search=bre'))->toBe(['Bread'])->and($names("brand_id={$atta->product->brand_id}"))->toBe(['Atta'])
        ->and($names('sort=available'))->toBe(['Curd', 'Bread', 'Atta'])->and($names('sort=changed'))->toBe(['Atta', 'Bread', 'Curd'])
        ->and($names('per_page=2&page=2'))->toBe(['Curd']);
    $staff->getJson(STOCK)->assertStatus(400);
});

it('shows one stock item with the value of a piece, and who holds the reserved ones', function (): void {
    [$store, $size, $staff] = [priceStore(), packOf(30000), stockStaff('admin')];
    $item = stockWith($store, $size, 20);
    $staff->getJson(STOCK."/{$item->id}")->assertOk()->assertJsonPath('data.stock_item.on_hand', 20)
        ->assertJsonPath('data.piece_value_paise', 30000)->assertJsonPath('data.value_basis', 'mrp')->assertJsonPath('data.approval_above_paise', 200000);
    setPrice($staff->signedIn(), $store, $size, 29000, ['cost_paise' => 25000]);
    $staff->getJson(STOCK."/{$item->id}")->assertJsonPath('data.piece_value_paise', 25000)->assertJsonPath('data.value_basis', 'cost');

    adjust($staff, $item, 'damaged', 9)->assertCreated()->assertJsonPath('data.status', 'waiting');
    $staff->getJson(STOCK."/{$item->id}/reserved")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.kind', 'adjustment')->assertJsonPath('data.0.pieces', 9);
});

it('sets a reorder level in one store or in all stores of the city', function (): void {
    [$store, $second] = [priceStore(), priceStore()];
    $delhi = priceStore(City::factory()->live()->create(['name' => 'Delhi', 'code' => 'DEL']));
    $size = packOf();
    [$item, $other, $far] = [stockWith($store, $size), stockWith($second, $size), stockWith($delhi, $size)];
    $staff = stockStaff('admin', name: 'Asha Rao');

    $staff->putJson(STOCK."/{$item->id}/reorder-level", ['reorder_level' => 12, 'version' => 1])->assertOk()
        ->assertJsonPath('data.reorder_level', 12)->assertJsonPath('data.level_version', 2)->assertJsonPath('data.status', 'low')->assertJsonPath('meta.changed_stores', 1);
    expect($other->refresh()->reorder_level)->toBeNull();
    // A movement does not touch the version of the level.
    moveStock($item, 1);
    $staff->putJson(STOCK."/{$item->id}/reorder-level", ['reorder_level' => 8, 'version' => 2, 'all_city_stores' => true])->assertOk()->assertJsonPath('meta.changed_stores', 2);
    expect($other->refresh()->reorder_level)->toBe(8)->and($far->refresh()->reorder_level)->toBeNull();

    $staff->putJson(STOCK."/{$item->id}/reorder-level", ['reorder_level' => 1, 'version' => 2])->assertStatus(409)
        ->assertJsonPath('code', 'STOCK_LEVEL_VERSION_CONFLICT')->assertJsonPath('changed_by', 'Asha Rao');
    $staff->putJson(STOCK."/{$item->id}/reorder-level", ['reorder_level' => null, 'version' => 3])->assertOk()->assertJsonPath('data.reorder_level', null);
    foreach ([['version' => 4], ['reorder_level' => -1, 'version' => 4], ['reorder_level' => 10000, 'version' => 4], ['reorder_level' => 5]] as $body) {
        $staff->putJson(STOCK."/{$item->id}/reorder-level", $body)->assertStatus(400);
    }

    // A manager of one store changes only that one.
    stockStaff('store_manager', $second)->putJson(STOCK."/{$other->id}/reorder-level", ['reorder_level' => 3, 'version' => 2, 'all_city_stores' => true])
        ->assertOk()->assertJsonPath('meta.changed_stores', 1);
    expect($item->refresh()->reorder_level)->toBeNull()
        ->and(AuditEntry::query()->where('action', 'stock.reorder_level_changed')->count())->toBe(5);
});

it('sets many reorder levels, all or nothing', function (): void {
    $store = priceStore();
    [$one, $two] = [stockWith($store, packOf(name: 'Atta')), stockWith($store, packOf(name: 'Bread'))];
    $staff = stockStaff('admin');
    $row = fn (StockItem $item, ?int $level, int $version = 1): array => ['stock_item_id' => $item->id, 'reorder_level' => $level, 'version' => $version];

    $staff->putJson(LEVELS, ['store_id' => $store->id, 'levels' => [$row($one, 4), $row($two, 6)]])->assertOk()->assertJsonPath('data.changed_products', 2);
    $staff->putJson(LEVELS, ['store_id' => $store->id, 'levels' => [$row($one, 9, 2), $row($two, 9, 1)]])->assertStatus(409)
        ->assertJsonPath('code', 'STOCK_LEVEL_VERSION_CONFLICT')->assertJsonPath('stock_item_ids', [$two->id]);
    expect($one->refresh()->reorder_level)->toBe(4);
    $staff->putJson(LEVELS, ['store_id' => $store->id, 'levels' => [$row($one, 4, 2), $row($two, null, 2)]])->assertOk()->assertJsonPath('data.changed_products', 1);
    $staff->putJson(LEVELS, ['store_id' => priceStore()->id, 'levels' => [$row($one, 4, 2)]])->assertNotFound();
    foreach ([[], array_fill(0, 101, $row($one, 1)), [$row($one, 1), $row($one, 2)]] as $levels) {
        $staff->putJson(LEVELS, ['store_id' => $store->id, 'levels' => $levels])->assertStatus(400);
    }
});

it('stops keeping a product that is sold out, until goods come in again', function (): void {
    $store = priceStore();
    $item = stockWith($store, packOf(), 2);
    $staff = stockStaff('admin');
    $staff->postJson(STOCK."/{$item->id}/stop-keeping")->assertStatus(409)->assertJsonPath('code', 'STOCK_STILL_THERE')->assertJsonPath('on_hand', 2);
    adjust($staff, $item, 'missing', 2)->assertCreated();
    foreach ([1, 2] as $ignored) {
        $staff->postJson(STOCK."/{$item->id}/stop-keeping")->assertOk()->assertJsonPath('data.kept', false);
    }
    expect(AuditEntry::query()->where('action', 'stock.stopped_keeping')->count())->toBe(1)
        ->and(app(FindsStoreStock::class)->of($store->id, [$item->pack_size_id]))->toBe([]);
    $staff->getJson(STOCK."?store_id={$store->id}")->assertJsonPath('meta.total', 0);

    moveStock($item, 5);
    $staff->getJson(STOCK."?store_id={$store->id}")->assertJsonPath('meta.total', 1);
    expect(app(FindsStoreStock::class)->of($store->id, [$item->pack_size_id]))->toBe([$item->pack_size_id => 5]);
});

it('leaves the goods of vendors in our stores out of everything', function (): void {
    $store = priceStore();
    $size = packOf();
    $item = StockItem::factory()->create(['store_id' => $store->id, 'city_id' => $store->city_id, 'pack_size_id' => $size->id, 'product_id' => $size->product_id, 'vendor_id' => pricingVendor()->vendor_id]);
    $staff = stockStaff('admin');
    $staff->getJson(STOCK."?store_id={$store->id}")->assertJsonPath('meta.total', 0);
    $staff->getJson(LOW_STOCK)->assertJsonPath('meta.total', 0);
    $staff->getJson(STOCK."/{$item->id}")->assertNotFound();
    expect(app(FindsStoreStock::class)->of($store->id, [$size->id]))->toBe([]);
    // Ours can stand next to it.
    stockWith($store, $size, 3);
    expect(app(FindsStoreStock::class)->of($store->id, [$size->id]))->toBe([$size->id => 3]);
    DB::table('inventory.stock_items')->where('id', $item->id)->delete();
});
