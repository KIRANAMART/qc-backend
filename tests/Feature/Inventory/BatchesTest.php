<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\LockStock;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Contracts\Batches\PickBatch;
use App\Modules\Inventory\Contracts\Batches\PlansPicking;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Modules\Inventory\Domain\SellUntil;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-501 / KAN-532 and 533: first expired, first out, goods past their last day to sell, and the near-expiry report.
 */

require_once __DIR__.'/../../Support/purchasing.php';

uses(RefreshDatabase::class);

it('knows the last day to sell', function (?int $shelfLife, string $until): void {
    expect(SellUntil::of('2026-12-31', $shelfLife))->toBe($until);
})->with(['2 days' => [2, '2026-12-30'], '10 days' => [10, '2026-12-28'], '150 days' => [150, '2026-11-16'], '365 days' => [365, '2026-11-16'], 'unknown' => [null, '2026-11-16']]);

it('takes the batch that ends first, with a ledger row for each batch', function (): void {
    $staff = stockStaff('admin');
    [$store, $milk] = [priceStore(), packToBuy()];
    receive($staff, $store, supplier($staff), $milk, [batchOf(5, 150, 'LATE'), batchOf(3, 60, 'SOON'), batchOf(4, 90, 'MID')]);
    $item = itemOf($store, $milk);
    $plan = app(PlansPicking::class)->of($store->id, [$milk->id => 5]);
    expect(array_map(fn (PickBatch $pick): array => [$pick->batchNumber, $pick->pieces, $pick->expiresOn], $plan[$milk->id]))->toBe([['SOON', 3, IndianDay::in(60)], ['MID', 2, IndianDay::in(90)]]);

    moveStock($item, -5);
    expect(batchesOf($item))->toBe([['MID', 2, 0], ['LATE', 5, 0]])
        ->and(StockMovement::query()->where('quantity', '<', 0)->orderBy('seq')->get()->map(fn (StockMovement $row): array => [$row->batch_number, $row->quantity])->all())->toBe([['SOON', -3], ['MID', -2]]);
    $staff->getJson(STOCK."/{$item->id}/batches")->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.batch_number', 'MID')->assertJsonPath('data.0.days_left', 45);
    expectLedgerToMatch();
});

it('takes pieces off sale the night after the last day to sell', function (): void {
    $staff = stockStaff('admin');
    [$store, $milk] = [priceStore(), packToBuy()];
    receive($staff, $store, supplier($staff), $milk, [batchOf(3, 46, 'OLD'), batchOf(5, 150, 'NEW')]);
    $item = itemOf($store, $milk);
    reserveStock($item, 6);
    $this->travel(1)->days();
    $this->artisan('inventory:block-expired')->assertSuccessful();
    expect(batchesOf($item))->toBe([['OLD', 3, 0], ['NEW', 5, 0]]);

    $this->travel(1)->days();
    $this->artisan('inventory:block-expired')->assertSuccessful();
    $this->artisan('inventory:block-expired')->assertSuccessful();
    // 6 are promised, so only 2 can be held now.
    expect(batchesOf($item))->toBe([['OLD', 3, 2], ['NEW', 5, 0]])->and(stockOf($item))->toBe([8, 8]);
    $staff = stockStaff('admin');
    $staff->getJson(STOCK."/{$item->id}/reserved")->assertOk()->assertJsonPath('data.0.kind', 'expired_batch')->assertJsonPath('data.0.pieces', 2)->assertJsonPath('data.0.number', 'OLD');
    // The order is packed from the good batch first.
    DB::transaction(fn () => app(ChangeStock::class)([StockChange::reserve(app(LockStock::class)->one($item->id), -6)]));
    $this->artisan('inventory:block-expired')->assertSuccessful();
    expect(batchesOf($item))->toBe([['OLD', 3, 3], ['NEW', 5, 0]])->and(stockOf($item))->toBe([8, 3]);
    moveStock($item, -4);
    expect(batchesOf($item))->toBe([['OLD', 3, 3], ['NEW', 1, 0]]);

    // Taken off the shelf.
    $batch = StockBatch::query()->where('batch_number', 'OLD')->sole();
    adjust($staff, $item, 'expired', 3, ['batch_id' => $batch->id])->assertCreated()->assertJsonPath('data.batch_id', $batch->id);
    expect(batchesOf($item))->toBe([['NEW', 1, 0]])->and(stockOf($item))->toBe([1, 0]);
    adjust($staff, $item, 'expired', 1, ['batch_id' => $batch->id])->assertConflict()->assertJsonPath('code', 'BATCH_NOT_ENOUGH');
    expectLedgerToMatch();
});

it('reports what ends soon, what has to go and what has no date', function (): void {
    $staff = stockStaff('admin');
    [$store, $second, $milk, $supplier] = [priceStore(), priceStore(), packToBuy(), supplier($staff)];
    receive($staff, $store, $supplier, $milk, [batchOf(3, 45, 'TODAY'), batchOf(4, 52, 'WEEK'), batchOf(5, 53, 'LATER')]);
    receive($staff, $second, $supplier, $milk, [batchOf(2, 50, 'WEEK')]);
    stockWith($store, packToBuy(name: 'Curd'), 7);

    $list = $staff->getJson(BATCHES."?store_id={$store->id}")->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.batch_number', 'TODAY')->assertJsonPath('data.0.days_left', 0)
        ->assertJsonPath('data.0.value_paise', 3 * 8400)->assertJsonPath('data.0.stock_item.id', itemOf($store, $milk)->id);
    expect($list->json('meta.tabs'))->toEqual([
        'soon' => ['batches' => 2, 'pieces' => 7, 'value_paise' => 7 * 8400], 'take_off' => ['batches' => 0, 'pieces' => 0, 'value_paise' => 0],
        'no_date' => ['batches' => 1, 'pieces' => 7, 'value_paise' => 0], 'all' => ['batches' => 4, 'pieces' => 19, 'value_paise' => 12 * 8400],
    ]);
    $rows = fn (string $query): array => array_column($staff->getJson(BATCHES."?{$query}")->assertOk()->json('data'), 'pieces');
    expect($rows('days=8'))->toBe([3, 2, 4, 5])->and($rows('tab=no_date'))->toBe([7])->and($rows('tab=all&search=week'))->toBe([2, 4])->and($rows('tab=all&search=curd'))->toBe([7])->and($rows('tab=take_off'))->toBe([]);
    $staff->getJson(BATCHES.'/by-store')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.store.id', $store->id)->assertJsonPath('data.0.soon.pieces', 7)->assertJsonPath('data.1.soon.pieces', 2);

    $this->travel(1)->days();
    $staff = stockStaff('admin');
    $staff->getJson(BATCHES.'?tab=take_off')->assertJsonCount(1, 'data')->assertJsonPath('data.0.days_left', -1);
    $staff->getJson(BATCHES.'?tab=next_year')->assertStatus(400);
    $other = stockStaff('store_manager', $second);
    $other->getJson(BATCHES.'?tab=all')->assertJsonCount(1, 'data');
    $other->getJson(BATCHES.'/by-store')->assertJsonCount(1, 'data');
    $other->getJson(BATCHES."?store_id={$store->id}")->assertNotFound();
    $other->getJson(STOCK.'/'.itemOf($store, $milk)->id.'/batches')->assertNotFound();
    stockStaff(['inventory.overview.view'])->getJson(BATCHES)->assertForbidden();
});

it('gives pieces without a date their dates, a part at a time', function (): void {
    $staff = stockStaff('admin');
    [$store, $milk] = [priceStore(), packToBuy()];
    $item = stockWith($store, $milk, 10);
    $unknown = StockBatch::query()->where('stock_item_id', $item->id)->sole();
    $fix = fn (array $fields) => $staff->patchJson(BATCHES."/{$unknown->id}", $fields + ['expires_on' => IndianDay::in(100), 'reason' => 'Read on the pack', 'version' => $unknown->refresh()->version]);
    $fix(['pieces' => 4, 'batch_number' => 'B1'])->assertOk()->assertJsonPath('data.pieces', 4)->assertJsonPath('data.batch_number', 'B1')->assertJsonPath('data.sell_until', IndianDay::in(55));
    $fix(['pieces' => 7])->assertConflict()->assertJsonPath('code', 'BATCH_NOT_ENOUGH');
    $fix(['version' => 1])->assertConflict()->assertJsonPath('code', 'BATCH_VERSION_CONFLICT');
    $fix(['expires_on' => IndianDay::in(-1)])->assertStatus(400);
    $fix(['expires_on' => IndianDay::in(300)])->assertStatus(400);
    $fix(['reason' => 'abc'])->assertStatus(400);
    // Too close to its date: off sale at once, and back when the date was a mistake.
    $fix(['expires_on' => IndianDay::in(20)])->assertOk()->assertJsonPath('data.blocked', 6);
    expect(stockOf($item))->toBe([10, 6]);
    $fix(['expires_on' => IndianDay::in(120), 'batch_number' => 'B2'])->assertOk()->assertJsonPath('data.blocked', 0);
    expect(stockOf($item))->toBe([10, 0])->and(batchesOf($item))->toBe([['B1', 4, 0], ['B2', 6, 0]])->and(AuditEntry::query()->where('action', 'batch.corrected')->count())->toBe(3);
    expectLedgerToMatch();

    // New pieces without a batch get one of their own again.
    moveStock($item, 2);
    expect(batchesOf($item))->toBe([['B1', 4, 0], ['B2', 6, 0], [null, 2, 0]]);
    stockStaff('store_manager', priceStore())->patchJson(BATCHES."/{$unknown->id}", ['expires_on' => IndianDay::in(100), 'reason' => 'Read on the pack', 'version' => 1])->assertNotFound();
    stockStaff(['inventory.batches.view'])->patchJson(BATCHES."/{$unknown->id}", [])->assertForbidden();
});

it('moves the last day to sell when the catalog corrects the shelf life', function (): void {
    $staff = stockStaff('admin');
    [$store, $milk] = [priceStore(), packToBuy()];
    receive($staff, $store, supplier($staff), $milk, [batchOf(5, 60)]);
    Product::query()->whereKey($milk->product_id)->update(['status' => 'draft']);
    $product = $staff->getJson("/admin/v1/catalog/products/{$milk->product_id}")->assertOk()->json('data');
    $form = formOf($product);
    $shelfLife = answer('shelf_life', 100);
    $form['attributes'] = array_map(fn (array $answer): array => $answer['attribute_id'] === $shelfLife['attribute_id'] ? $shelfLife : $answer, $form['attributes']);
    $staff->patchJson("/admin/v1/catalog/products/{$milk->product_id}", $form)->assertOk();
    expect(StockBatch::query()->sole()->sell_until)->toBe(IndianDay::in(30));
});
