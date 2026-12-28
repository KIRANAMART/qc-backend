<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Outbox\OutboxMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

/*
 * KAN-500 / KAN-529: stock adjustments. MRP is 100 rupees here, so more than 20 pieces need an approval.
 */

require_once __DIR__.'/../../Support/inventory.php';

uses(RefreshDatabase::class);

it('saves a small adjustment at once, with movement, event and audit entry', function (string $reason, int $pieces, array $fields, int $onHand, string $type): void {
    $item = stockWith(priceStore(), packOf(10000), 30);
    adjust(stockStaff('store_manager', DarkStore::query()->findOrFail($item->store_id), name: 'Asha Rao'), $item, $reason, $pieces, $fields)->assertCreated()
        ->assertJsonPath('data.status', 'saved')->assertJsonPath('data.quantity', $onHand - 30)->assertJsonPath('data.value_paise', $pieces * 10000)->assertJsonPath('data.value_basis', 'mrp')
        ->assertJsonPath('data.stock_item.on_hand', $onHand)->assertJsonPath('data.created_by_name', 'Asha Rao')->assertJsonPath('data.decided_by_name', null);

    $adjustment = StockAdjustment::query()->sole();
    $movement = StockMovement::query()->orderByDesc('seq')->firstOrFail();
    expect(stockOf($item))->toBe([$onHand, 0])
        ->and([$movement->type->value, $movement->quantity, $movement->ref_id, $movement->ref_number, $movement->actor_name, $movement->approved_by_name])
        ->toBe([$type, $onHand - 30, $adjustment->id, $adjustment->displayNumber(), 'Asha Rao', null])
        ->and(stockEvents())->toHaveCount(2)
        ->and(AuditEntry::query()->where('action', 'adjustment.saved')->count())->toBe(1);
    expectLedgerToMatch();
})->with([
    'damaged' => ['damaged', 20, [], 10, 'damage'],
    'expired' => ['expired', 2, [], 28, 'expiry'],
    'missing' => ['missing', 1, [], 29, 'missing'],
    'found' => ['found', 3, [], 33, 'found'],
    'correction up' => ['correction', 4, ['direction' => 'add', 'note' => 'Typed 1 instead of 5'], 34, 'adjust'],
    'correction down' => ['correction', 4, ['direction' => 'take_out', 'note' => 'Typed 5 instead of 1'], 26, 'adjust'],
]);

it('checks the form', function (): void {
    $item = stockWith(priceStore(), packOf(10000), 30);
    $staff = stockStaff('admin');
    foreach ([['damaged', 0], ['damaged', 10000], ['gift', 1], ['correction', 1], ['correction', 1, ['direction' => 'add']], ['correction', 1, ['direction' => 'add', 'note' => 'abc']],
        ['correction', 1, ['note' => 'Typed twice']], ['damaged', 1, ['idempotency_key' => 'short']], ['damaged', 1, ['seen_on_hand' => null]], ['damaged', 1, ['note' => str_repeat('a', 201)]]] as $case) {
        adjust($staff, $item, ...$case)->assertStatus(400);
    }
    expect(stockOf($item))->toBe([30, 0]);
});

it('lets a large one wait and keeps its pieces off sale until somebody else approves it', function (): void {
    $item = stockWith(priceStore(), packOf(10000), 30, reserved: 5);
    $id = adjust(stockStaff('store_manager', DarkStore::query()->findOrFail($item->store_id), name: 'Asha Rao'), $item, 'damaged', 21, ['note' => 'Fridge was off'])->assertCreated()
        ->assertJsonPath('data.status', 'waiting')->assertJsonPath('data.stock_item.available', 4)->json('data.id');
    expect(stockOf($item))->toBe([30, 26])->and(StockMovement::query()->count())->toBe(1);

    $boss = stockStaff('city_head', City::query()->findOrFail($item->city_id), name: 'Ravi Kumar');
    $boss->getJson(ADJUSTMENTS."/{$id}")->assertOk()->assertJsonPath('data.on_hand_after', 9)->assertJsonPath('data.is_yours', false)->assertJsonPath('data.same_reason.days', 30);
    $boss->postJson(ADJUSTMENTS."/{$id}/approve")->assertOk()->assertJsonPath('data.adjustment.status', 'saved')->assertJsonPath('data.adjustment.decided_by_name', 'Ravi Kumar')
        ->assertJsonPath('data.on_hand_after', null);
    $movement = StockMovement::query()->orderByDesc('seq')->firstOrFail();
    expect(stockOf($item))->toBe([9, 5])
        ->and([$movement->quantity, $movement->actor_name, $movement->approved_by_name, $movement->note])->toBe([-21, 'Asha Rao', 'Ravi Kumar', 'Fridge was off']);
    foreach (['approve', 'reject'] as $action) {
        $boss->postJson(ADJUSTMENTS."/{$id}/{$action}", ['reason' => 'Too many'])->assertStatus(409)->assertJsonPath('code', 'ADJUSTMENT_ALREADY_DECIDED')->assertJsonPath('decided_by', 'Ravi Kumar');
    }
    expectLedgerToMatch();
});

it('gives the pieces back when it is rejected', function (): void {
    $item = stockWith(priceStore(), packOf(10000), 30);
    $id = adjust(stockStaff('admin', name: 'Asha Rao'), $item, 'missing', 25)->json('data.id');
    $boss = stockStaff('admin', name: 'Ravi Kumar');
    $boss->postJson(ADJUSTMENTS."/{$id}/reject", ['reason' => 'no'])->assertStatus(400);
    $boss->postJson(ADJUSTMENTS."/{$id}/reject", ['reason' => 'Look in the back room first'])->assertOk()
        ->assertJsonPath('data.adjustment.status', 'rejected')->assertJsonPath('data.adjustment.decision_note', 'Look in the back room first');
    expect(stockOf($item))->toBe([30, 0])->and(StockMovement::query()->count())->toBe(1);
});

it('adds found pieces only after the approval', function (): void {
    $item = stockWith(priceStore(), packOf(10000), 1);
    $id = adjust(stockStaff('admin'), $item, 'found', 30)->assertJsonPath('data.status', 'waiting')->json('data.id');
    expect(stockOf($item))->toBe([1, 0]);
    stockStaff('admin')->postJson(ADJUSTMENTS."/{$id}/approve")->assertOk();
    expect(stockOf($item))->toBe([31, 0]);
});

it('lets nobody decide about their own one, except a super admin', function (): void {
    $item = stockWith(priceStore(), packOf(10000), 100);
    $staff = stockStaff('admin');
    $id = adjust($staff, $item, 'damaged', 21)->json('data.id');
    $staff->getJson(ADJUSTMENTS."/{$id}")->assertJsonPath('data.is_yours', true);
    foreach (['approve', 'reject'] as $action) {
        $staff->postJson(ADJUSTMENTS."/{$id}/{$action}", ['reason' => 'My mistake'])->assertForbidden()->assertJsonPath('code', 'ADJUSTMENT_IS_YOURS');
    }
    $boss = stockStaff('super_admin');
    $boss->postJson(ADJUSTMENTS.'/'.adjust($boss, $item, 'damaged', 21)->json('data.number').'/approve')->assertOk();
    expect(AuditEntry::query()->where('action', 'adjustment.approved_own')->count())->toBe(1);
    stockStaff('store_manager', DarkStore::query()->findOrFail($item->store_id))->postJson(ADJUSTMENTS."/{$id}/approve")->assertForbidden();
});

it('needs an approval when nobody knows the value', function (): void {
    $size = packOf();
    $size->update(['mrp_paise' => null]);
    adjust(stockStaff('admin'), stockWith(priceStore(), $size, 5), 'damaged', 1)->assertCreated()
        ->assertJsonPath('data.status', 'waiting')->assertJsonPath('data.value_paise', null);
});

it('says when the stock changed meanwhile or is not enough', function (): void {
    $item = stockWith(priceStore(), packOf(10000), 10, reserved: 4);
    $staff = stockStaff('admin');
    $body = adjustBody($item, 'damaged', 2);
    moveStock($item, -1);
    $staff->postJson(ADJUSTMENTS, $body)->assertStatus(409)->assertJsonPath('code', 'STOCK_CHANGED')->assertJsonPath('on_hand', 9)->assertJsonPath('available', 5);
    // Small and large, it is the same answer.
    foreach ([6, 25] as $pieces) {
        adjust($staff, $item, 'damaged', $pieces)->assertStatus(409)->assertJsonPath('code', 'STOCK_NOT_AVAILABLE')->assertJsonPath('available', 5)->assertJsonPath('reserved', 4);
    }
    adjust($staff, $item, 'damaged', 5)->assertCreated();
    expect(stockOf($item))->toBe([4, 4]);
});

it('saves the same key only once', function (): void {
    $item = stockWith(priceStore(), packOf(10000), 10);
    $staff = stockStaff('admin');
    $body = adjustBody($item, 'damaged', 2);
    $first = $staff->postJson(ADJUSTMENTS, $body)->assertCreated()->json('data.id');
    $staff->postJson(ADJUSTMENTS, $body)->assertCreated()->assertJsonPath('data.id', $first);
    $staff->postJson(ADJUSTMENTS, ['quantity' => 3] + $body)->assertStatus(409)->assertJsonPath('code', 'IDEMPOTENCY_KEY_REUSED');
    expect(stockOf($item))->toBe([8, 0])->and(StockAdjustment::query()->count())->toBe(1);
    // A key is only known to the person who made it.
    stockStaff('admin')->postJson(ADJUSTMENTS, ['seen_on_hand' => 8] + $body)->assertCreated();
    expect(stockOf($item))->toBe([6, 0]);
});

it('reverses an adjustment once, with a second movement', function (): void {
    $item = stockWith(priceStore(), packOf(10000), 10);
    $staff = stockStaff('store_manager', DarkStore::query()->findOrFail($item->store_id), name: 'Asha Rao');
    $id = adjust($staff, $item, 'damaged', 3)->json('data.id');
    $staff->postJson(ADJUSTMENTS."/{$id}/reverse")->assertOk()->assertJsonPath('data.adjustment.status', 'reversed')->assertJsonPath('data.adjustment.reversed_by_name', 'Asha Rao');
    expect(stockOf($item))->toBe([10, 0])->and(StockMovement::query()->orderByDesc('seq')->firstOrFail()->type->value)->toBe('reversal');
    $staff->postJson(ADJUSTMENTS."/{$id}/reverse")->assertStatus(409)->assertJsonPath('code', 'ADJUSTMENT_NOT_REVERSIBLE');

    // Found pieces that are sold already can't go away again.
    $id = adjust($staff, $item, 'found', 5)->json('data.id');
    moveStock($item, -12);
    $staff->postJson(ADJUSTMENTS."/{$id}/reverse")->assertStatus(409)->assertJsonPath('code', 'STOCK_NOT_AVAILABLE');
    expectLedgerToMatch();
});

it('lets only an approver reverse a large one', function (): void {
    $item = stockWith(priceStore(), packOf(10000), 30);
    $manager = stockStaff('store_manager', DarkStore::query()->findOrFail($item->store_id));
    $id = adjust($manager, $item, 'damaged', 21)->json('data.id');
    $manager->postJson(ADJUSTMENTS."/{$id}/reverse")->assertStatus(409);
    $boss = stockStaff('admin');
    $boss->postJson(ADJUSTMENTS."/{$id}/approve")->assertOk();
    stockStaff('store_manager', DarkStore::query()->findOrFail($item->store_id))->postJson(ADJUSTMENTS."/{$id}/reverse")->assertForbidden()->assertJsonPath('code', 'ADJUSTMENT_NEEDS_APPROVER');
    $boss->postJson(ADJUSTMENTS."/{$id}/reverse")->assertOk();
    expect(stockOf($item))->toBe([30, 0]);
});

it('lists adjustments, and never forgets one that waits', function (): void {
    [$store, $staff] = [priceStore(), stockStaff('admin')];
    [$atta, $bread] = [stockWith($store, packOf(10000, name: 'Atta'), 100), stockWith($store, packOf(10000, name: 'Bread'), 100)];
    $this->travelTo(now()->subDays(40));
    $old = adjust($staff, $atta, 'damaged', 21)->json('data');
    $this->travelBack();
    $new = adjust($staff, $bread, 'damaged', 22)->json('data');
    $small = adjust($staff, $atta, 'expired', 1)->json('data');

    $staff->getJson(ADJUSTMENTS)->assertOk()->assertJsonPath('meta.status_counts', ['all' => 2, 'waiting' => 2])->assertJsonPath('data.0.id', $small['id'])->assertJsonPath('data.1.id', $new['id']);
    expect($staff->getJson(ADJUSTMENTS.'?status=waiting')->json('data.*.id'))->toBe([$old['id'], $new['id']]);
    $ids = fn (string $query): array => $staff->getJson(ADJUSTMENTS."?{$query}")->assertOk()->json('data.*.id');
    expect($ids('reason=expired'))->toBe([$small['id']])->and($ids('search=bread'))->toBe([$new['id']])->and($ids("search={$small['number']}"))->toBe([$small['id']])
        ->and($ids('status=saved'))->toBe([$small['id']])->and($ids('store_id='.priceStore()->id))->toBe([])
        ->and($ids('from='.now('Asia/Kolkata')->subDays(60)->format('Y-m-d')))->toHaveCount(3);
    $staff->getJson(ADJUSTMENTS.'?from='.now('Asia/Kolkata')->subDays(95)->format('Y-m-d'))->assertStatus(400);

    $id = adjust($staff, $atta, 'expired', 4)->json('data.id');
    $staff->getJson(ADJUSTMENTS."/{$id}")->assertJsonPath('data.same_reason', ['days' => 30, 'adjustments' => 1, 'pieces' => 1, 'value_paise' => 10000]);
    $staff->getJson(ADJUSTMENTS.'/'.strtolower((string) Str::ulid()))->assertNotFound();
    expect(OutboxMessage::query()->count())->toBeGreaterThan(0);
});
