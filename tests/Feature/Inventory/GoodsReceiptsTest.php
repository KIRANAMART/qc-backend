<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-501 / KAN-532: goods receipts. Milk keeps 180 days, so its last day to sell is 45 days before the best before date.
 */

require_once __DIR__.'/../../Support/purchasing.php';

uses(RefreshDatabase::class);

it('puts goods in stock with a ledger row for each batch', function (): void {
    $staff = stockStaff('admin', name: 'Asha Rao');
    [$store, $milk, $soap] = [priceStore(), packToBuy(), packWithoutDate()];
    $receipt = startReceipt($staff, $order = sentOrder($staff, $store, supplier($staff), [[$milk, 10], [$soap, 4, 5000]]));
    countGoods($staff, $receipt, $milk, [batchOf(6, 150, 'B2'), batchOf(4, 100, 'B1')])->assertOk()->assertJsonPath('data.came', 10)->assertJsonPath('data.counted_by_name', 'Asha Rao')
        ->assertJsonPath('data.batches.0.sell_until', IndianDay::in(105))->assertJsonPath('data.batches.0.mrp_paise', 10000);
    countGoods($staff, $receipt, $soap, [batchOf(4, null)])->assertOk();
    typeInvoice($staff, $receipt, 'INV-1', 110000)->assertOk();
    expect(StockItem::query()->count())->toBe(0);

    // 10 x 80 + 5%, 4 x 50 + 18% = 840 + 236 rupees.
    finishReceipt($staff, $receipt)->assertOk()->assertJsonPath('data.receipt.status', 'finished')->assertJsonPath('data.receipt.value_paise', 107600)
        ->assertJsonPath('data.receipt.invoice_difference_paise', 2400)->assertJsonPath('data.receipt.pieces', 14)->assertJsonPath('data.receipt.rest_comes_later', null);

    $number = GoodsReceipt::query()->sole()->displayNumber();
    $item = itemOf($store, $milk);
    expect(stockOf($item))->toBe([10, 0])->and(stockOf(itemOf($store, $soap)))->toBe([4, 0])
        ->and(batchesOf($item))->toBe([['B1', 4, 0], ['B2', 6, 0]])
        // Without a number on the pack, the receipt is the number.
        ->and(batchesOf(itemOf($store, $soap)))->toBe([[$number, 4, 0]]);
    $rows = StockMovement::query()->orderBy('seq')->get();
    expect($rows->map(fn (StockMovement $row): array => [$row->type, $row->quantity, $row->batch_number, $row->ref_number])->all())->toBe([
        [MovementType::Receive, 6, 'B2', $number], [MovementType::Receive, 4, 'B1', $number], [MovementType::Receive, 4, $number, $number],
    ])->and($rows->pluck('batch_id')->filter()->unique())->toHaveCount(3)
        ->and(StockBatch::query()->where('batch_number', 'B1')->sole()->only(['cost_paise', 'sell_until', 'supplier_name', 'received_on']))
        ->toBe(['cost_paise' => 8400, 'sell_until' => IndianDay::in(55), 'supplier_name' => 'Fresh Dairy Traders', 'received_on' => IndianDay::today()])
        ->and(AuditEntry::query()->where('action', 'receipt.finished')->count())->toBe(1);
    $staff->getJson(MOVEMENTS."?store_id={$store->id}&pack_size_id={$milk->id}")->assertOk()->assertJsonPath('data.0.batch_number', 'B1');
    $staff->getJson(ORDERS_TO_SUPPLIERS."/{$order['id']}")->assertJsonPath('data.order.status', 'closed');
    expectLedgerToMatch();

    finishReceipt($staff, $receipt)->assertConflict()->assertJsonPath('code', 'RECEIPT_NOT_COUNTING');
    expect(stockOf($item))->toBe([10, 0]);
});

it('checks every product that is counted', function (): void {
    $staff = stockStaff('admin');
    [$store, $milk] = [priceStore(), packToBuy()];
    $receipt = startReceipt($staff, sentOrder($staff, $store, supplier($staff), [[$milk, 10]]));
    $errors = fn (array $batches, array $fields = []): array => catalogErrors(countGoods($staff, $receipt, $milk, $batches, $fields));
    expect($errors([batchOf(5)], ['came' => 6]))->toHaveKey('batches')
        // 10% more than ordered can stay.
        ->and($errors([batchOf(12)]))->toHaveKey('came')
        ->and($errors([], ['came' => 1, 'refused' => 2, 'refuse_reason' => 'damaged']))->toHaveKey('refused')
        ->and($errors([batchOf(8)], ['came' => 10, 'refused' => 2]))->toHaveKey('refuse_reason')
        ->and($errors([batchOf(5, null)]))->toHaveKey('batches.0.expires_on')
        ->and($errors([batchOf(5, -1)]))->toHaveKey('batches.0.expires_on')
        // The last day to sell was yesterday, or the year is wrong.
        ->and($errors([batchOf(5, 44)]))->toHaveKey('batches.0.expires_on')
        ->and($errors([batchOf(5, 212)]))->toHaveKey('batches.0.expires_on')
        ->and($errors([batchOf(5, 100, 'b1'), batchOf(1, 100, 'B1')]))->toHaveKey('batches.1.pieces');
    countGoods($staff, $receipt, $milk, [batchOf(5, 45), batchOf(6, 211)])->assertOk();
    countGoods($staff, $receipt, $milk, [batchOf(8)], ['came' => 10, 'refused' => 2, 'refuse_reason' => 'short_date'])->assertOk()->assertJsonPath('data.refuse_reason', 'short_date');
    countGoods($staff, $receipt, $milk, [], ['came' => null])->assertOk()->assertJsonPath('data.came', null)->assertJsonPath('data.counted_at', null);
});

it('needs the batch number of medicines', function (): void {
    $staff = stockStaff('admin');
    $pills = medicine();
    $chemist = supplier($staff, ['sells' => ['medicines'], 'drug_licence_number' => 'KA-20B-1', 'drug_licence_until' => IndianDay::in(200)]);
    $receipt = startReceipt($staff, sentOrder($staff, priceStore(), $chemist, [[$pills, 5]]));
    $staff->getJson(RECEIPTS."/{$receipt}")->assertJsonPath('data.lines.0.needs_batch_number', true)->assertJsonPath('data.lines.0.needs_date', true);
    expect(catalogErrors(countGoods($staff, $receipt, $pills, [batchOf(5, 400)])))->toHaveKey('batches.0.batch_number');
    countGoods($staff, $receipt, $pills, [batchOf(5, 400, 'P77')])->assertOk();
});

it('finishes only when all is there', function (): void {
    $staff = stockStaff('admin');
    [$store, $milk, $curd] = [priceStore(), packToBuy(), packToBuy(name: 'Curd')];
    $order = sentOrder($staff, $store, supplier($staff), [[$milk, 10], [$curd, 5]]);
    $receipt = startReceipt($staff, $order);
    countGoods($staff, $receipt, $milk, [batchOf(4)])->assertOk();
    finishReceipt($staff, $receipt)->assertConflict()->assertJsonPath('code', 'RECEIPT_NOT_COMPLETE')->assertJsonCount(1, 'line_ids');
    countGoods($staff, $receipt, $curd, [])->assertOk();
    finishReceipt($staff, $receipt)->assertConflict()->assertJsonPath('code', 'RECEIPT_NEEDS_INVOICE');
    typeInvoice($staff, $receipt)->assertOk();
    finishReceipt($staff, $receipt)->assertConflict()->assertJsonPath('code', 'RECEIPT_REST_OPEN')->assertJsonPath('missing_pieces', 11);
    expect(StockMovement::query()->count())->toBe(0);
    finishReceipt($staff, $receipt, false)->assertOk()->assertJsonPath('data.receipt.rest_comes_later', false);
    $staff->getJson(ORDERS_TO_SUPPLIERS."/{$order['id']}")->assertJsonPath('data.order.status', 'closed')->assertJsonPath('data.order.received_pieces', 4)->assertJsonPath('data.order.end_reason', 'The rest does not come.');

    $empty = startReceipt($staff, sentOrder($staff, $store, supplier($staff, ['gstin' => null]), [[$milk, 10]]));
    countGoods($staff, $empty, $milk, [])->assertOk();
    typeInvoice($staff, $empty)->assertOk();
    finishReceipt($staff, $empty, true)->assertConflict()->assertJsonPath('code', 'RECEIPT_IS_EMPTY');
});

it('looks at the dates again when it is finished on another day', function (): void {
    $staff = stockStaff('admin');
    [$store, $milk] = [priceStore(), packToBuy()];
    $receipt = startReceipt($staff, sentOrder($staff, $store, supplier($staff), [[$milk, 5]]));
    countGoods($staff, $receipt, $milk, [batchOf(5, 45)])->assertOk();
    typeInvoice($staff, $receipt)->assertOk();
    $this->travel(1)->days();
    finishReceipt(stockStaff('admin'), $receipt)->assertConflict()->assertJsonPath('code', 'RECEIPT_DATES_TOO_CLOSE')->assertJsonCount(1, 'line_ids');
    expect(StockItem::query()->sum('on_hand'))->toEqual(0)->and(StockBatch::query()->count())->toBe(0);
});

it('takes the same invoice once', function (): void {
    $staff = stockStaff('admin');
    [$store, $milk, $supplier] = [priceStore(), packToBuy(), supplier($staff)];
    $first = startReceipt($staff, sentOrder($staff, $store, $supplier, [[$milk, 5]]));
    $second = startReceipt($staff, sentOrder($staff, $store, $supplier, [[$milk, 5]]));
    typeInvoice($staff, $first, 'inv-9')->assertOk();
    typeInvoice($staff, $first, 'inv-9')->assertOk();
    typeInvoice($staff, $second, 'INV-9')->assertConflict()->assertJsonPath('code', 'INVOICE_EXISTS')->assertJsonPath('receipt.id', $first);
    $staff->postJson(RECEIPTS."/{$first}/throw-away")->assertOk()->assertJsonPath('data.status', 'thrown_away');
    typeInvoice($staff, $second, 'INV-9')->assertOk();
    $staff->putJson(RECEIPTS."/{$second}/invoice", ['invoice_number' => 'A', 'invoice_date' => IndianDay::in(1)])->assertStatus(400);
});

it('has one open receipt for an order, and can throw it away', function (): void {
    $staff = stockStaff('admin', name: 'Asha Rao');
    [$store, $milk] = [priceStore(), packToBuy()];
    $order = sentOrder($staff, $store, supplier($staff), [[$milk, 5]]);
    $receipt = startReceipt($staff, $order);
    stockStaff('admin')->postJson(RECEIPTS, ['purchase_order_id' => $order['id']])->assertOk()->assertJsonPath('data.receipt.id', $receipt)->assertJsonPath('data.receipt.started_by_name', 'Asha Rao');
    $staff->postJson(ORDERS_TO_SUPPLIERS."/{$order['id']}/cancel", ['reason' => 'Not needed'])->assertConflict()->assertJsonPath('code', 'PURCHASE_ORDER_BEING_COUNTED');
    $staff->postJson(RECEIPTS."/{$receipt}/throw-away")->assertOk();
    countGoodsAfterEnd($staff, $receipt);
    expect(startReceipt($staff, $order))->not->toBe($receipt)->and(StockItem::query()->count())->toBe(0);
});

function countGoodsAfterEnd(StockStaff $staff, string $receipt): void
{
    $line = $staff->getJson(RECEIPTS."/{$receipt}")->json('data.lines.0.id');
    $staff->putJson(RECEIPTS."/{$receipt}/lines/{$line}", ['came' => 0])->assertConflict()->assertJsonPath('code', 'RECEIPT_NOT_COUNTING');
}

it('adds the same batch up, and opens another one for another cost', function (): void {
    $staff = stockStaff('admin');
    [$store, $milk, $supplier] = [priceStore(), packToBuy(), supplier($staff)];
    receive($staff, $store, $supplier, $milk, [batchOf(5, 100, 'B1')]);
    receive($staff, $store, $supplier, $milk, [batchOf(3, 100, 'B1')]);
    receive($staff, $store, $supplier, $milk, [batchOf(2, 100, 'B1')], 7000);
    expect(batchesOf(itemOf($store, $milk)))->toBe([['B1', 8, 0], ['B1', 2, 0]]);
    expectLedgerToMatch();
});

it('saves the buying cost with GST, and sells packs with a lower MRP for less', function (): void {
    $staff = stockStaff('admin');
    [$store, $milk, $supplier] = [priceStore(), packToBuy(), supplier($staff)];
    setPrice($staff->signedIn(), $store, $milk, 9900);
    receive($staff, $store, $supplier, $milk, [batchOf(5)]);
    expect(storePrice($store, $milk)->only(['price_paise', 'cost_paise']))->toBe(['price_paise' => 9900, 'cost_paise' => 8400]);
    receive($staff, $store, $supplier, $milk, [batchOf(5, 160, 'OLD', 9500)]);
    expect(storePrice($store, $milk)->price_paise)->toBe(9500);
    receive($staff, $store, $supplier, $milk, [batchOf(5, 160, 'NEW', 11000)]);
    expect(storePrice($store, $milk)->price_paise)->toBe(9500);
});

it('lists what is expected and what came, for the own store only and without prices', function (): void {
    $admin = stockStaff('admin');
    [$store, $milk, $supplier] = [priceStore(), packToBuy(), supplier($admin)];
    $later = sentOrder($admin, $store, $supplier, [[$milk, 7]], ['expected_on' => IndianDay::in(3)]);
    $today = sentOrder($admin, $store, $supplier, [[$milk, 5]], ['expected_on' => IndianDay::today()]);
    $picker = stockStaff(['inventory.inward.view', 'inventory.inward.create'], $store, 'Asha Rao');
    $receipt = startReceipt($picker, $today);
    $rows = $picker->getJson(RECEIPTS.'/expected')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.purchase_order_id', $today['id'])->assertJsonPath('data.0.receipt.id', $receipt)
        ->assertJsonPath('data.0.pieces', 5)->assertJsonPath('data.1.number', $later['number'])->assertJsonPath('data.1.receipt', null);
    expect($rows->getContent())->not->toContain('price')->and($picker->getJson(RECEIPTS."/{$receipt}")->getContent())->not->toContain('price_paise');
    $number = $picker->getJson(RECEIPTS)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.counted_products', 0)->json('data.0.number');
    $picker->getJson(RECEIPTS."/{$number}")->assertOk()->assertJsonPath('data.receipt.id', $receipt);
    foreach (['search='.$number, 'search='.$today['number'], 'search=fresh', 'status=counting'] as $query) {
        $picker->getJson(RECEIPTS."?{$query}")->assertOk()->assertJsonCount(1, 'data');
    }
    $picker->getJson(RECEIPTS.'?status=finished')->assertJsonCount(0, 'data');
    $picker->getJson(RECEIPTS.'?from=2026-01-01&to=2026-12-31')->assertStatus(400);

    $other = stockStaff('store_manager', priceStore());
    $other->getJson(RECEIPTS.'/expected')->assertJsonCount(0, 'data');
    $other->getJson(RECEIPTS)->assertJsonCount(0, 'data');
    $other->getJson(RECEIPTS."/{$receipt}")->assertNotFound();
    $other->postJson(RECEIPTS, ['purchase_order_id' => $later['id']])->assertNotFound();
    finishReceipt($other, $receipt)->assertNotFound();
    stockStaff(['inventory.inward.view'])->postJson(RECEIPTS, ['purchase_order_id' => $later['id']])->assertForbidden();
});
