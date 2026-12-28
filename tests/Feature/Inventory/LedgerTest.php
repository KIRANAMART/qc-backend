<?php

declare(strict_types=1);

use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\LockStock;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Support\Outbox\OutboxMessage;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;

/*
 * KAN-500 / KAN-528: ChangeStock, the ledger and GET /admin/v1/inventory/movements.
 */

require_once __DIR__.'/../../Support/inventory.php';

uses(RefreshDatabase::class);

it('writes the stock, a movement and the event together', function (): void {
    $item = stockWith(priceStore(), packOf(), 10, reserved: 4);
    moveStock($item, -6);

    expect(stockOf($item))->toBe([4, 4])
        ->and(StockMovement::query()->orderBy('seq')->get()->map(fn (StockMovement $line): array => [$line->type->value, $line->quantity, $line->balance_after])->all())
        ->toBe([['receive', 10, 10], ['sale', -6, 4]])
        ->and(array_map(fn (array $change): array => [$change['quantity'], $change['on_hand'], $change['reserved'], $change['available'], $change['was_available'], $change['movement_type']], stockEvents()))
        ->toBe([[10, 10, 0, 10, 0, 'receive'], [0, 10, 4, 6, 10, null], [-6, 4, 4, 0, 6, 'sale']])
        ->and(stockEvents()[2]['movement_id'])->toBe(StockMovement::query()->orderByDesc('seq')->value('id'));
    expectLedgerToMatch();
});

it('saves nothing at all when something fails afterwards', function (): void {
    $item = stockWith(priceStore(), packOf(), 10);
    $events = OutboxMessage::query()->count();
    try {
        DB::transaction(function () use ($item): void {
            moveStock($item, -3);
            throw new RuntimeException('later');
        });
    } catch (RuntimeException) {
    }
    expect(stockOf($item))->toBe([10, 0])->and(StockMovement::query()->count())->toBe(1)->and(OutboxMessage::query()->count())->toBe($events);
});

it('never takes out more than is available', function (): void {
    $item = stockWith(priceStore(), packOf(), 5, reserved: 2);
    expect(fn () => moveStock($item, -4))->toThrow(StockException::class, 'Only 3 can be taken out. The other 2 are reserved.')
        ->and(fn () => reserveStock($item, 4))->toThrow(StockException::class)
        ->and(stockOf($item))->toBe([5, 2]);
    // Also not by hand in the database.
    foreach (['on_hand = -1', 'reserved = 6', 'on_hand = 1'] as $wrong) {
        expect(fn () => DB::transaction(fn () => DB::update("UPDATE inventory.stock_items SET {$wrong}")))->toThrow(QueryException::class);
    }
});

it('refuses wrong use in the code', function (): void {
    $item = stockWith(priceStore(), packOf(), 5);
    expect(fn () => DB::transaction(fn () => app(ChangeStock::class)([StockChange::free(app(LockStock::class)->one($item->id), 1)])))->toThrow(LogicException::class);
});

it('keeps the ledger as it is', function (): void {
    stockWith(priceStore(), packOf(), 5);
    foreach (['UPDATE inventory.stock_movements SET quantity = 6', 'DELETE FROM inventory.stock_movements'] as $sql) {
        expect(fn () => DB::transaction(fn () => DB::statement($sql)))->toThrow(QueryException::class, 'append-only');
    }
});

it('stays equal to the ledger through a long mix of changes', function (): void {
    $store = priceStore();
    $items = [stockWith($store, packOf(name: 'Atta'), 40), stockWith($store, packOf(name: 'Bread'), 25)];
    $staff = stockStaff('super_admin');
    mt_srand(500);
    for ($i = 0; $i < 60; $i++) {
        $item = $items[mt_rand(0, 1)];
        $pieces = mt_rand(1, 45);
        match (mt_rand(0, 4)) {
            0 => rescue(fn () => moveStock($item, -$pieces), report: false),
            1 => moveStock($item, $pieces),
            2 => adjust($staff, $item, 'damaged', $pieces),
            3 => adjust($staff, $item, 'found', $pieces),
            4 => ($id = $staff->getJson(ADJUSTMENTS.'?per_page=1')->json('data.0.id')) === null ?: $staff->postJson(ADJUSTMENTS."/{$id}/".['approve', 'reject', 'reverse'][mt_rand(0, 2)], ['reason' => 'Counted again']),
        };
    }
    expect(StockMovement::query()->count())->toBeGreaterThan(25);
    expectLedgerToMatch();
    foreach ($items as $item) {
        expect($item->refresh()->on_hand)->toBe((int) StockMovement::query()->where('stock_item_id', $item->id)->sum('quantity'));
    }
});

it('reports stock that somebody changed past the ledger', function (): void {
    Exceptions::fake();
    $item = stockWith(priceStore(), packOf(), 5);
    DB::update('UPDATE inventory.stock_items SET on_hand = 7');
    $this->artisan('inventory:check-ledger')->expectsOutputToContain("{$item->id}")->assertFailed();
    Exceptions::assertReported(fn (RuntimeException $problem): bool => str_contains($problem->getMessage(), '1 stock item(s)'));
});

it('lists movements with filters, newest first', function (): void {
    [$store, $staff] = [priceStore(), stockStaff('admin', name: 'Asha Rao')];
    [$atta, $bread] = [stockWith($store, packOf(name: 'Atta'), 10), stockWith($store, packOf(name: 'Bread'), 10)];
    stockWith(priceStore(), packOf(name: 'Curd'), 3);
    $number = adjust($staff, $atta, 'damaged', 2, ['note' => 'Bag was torn'])->assertCreated()->json('data.number');

    $list = $staff->getJson(MOVEMENTS."?store_id={$store->id}")->assertOk()->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.type', 'damage')->assertJsonPath('data.0.quantity', -2)->assertJsonPath('data.0.balance_after', 8)
        ->assertJsonPath('data.0.reference.number', $number)->assertJsonPath('data.0.actor_name', 'Asha Rao')->assertJsonPath('data.0.note', 'Bag was torn')
        ->assertJsonPath('data.1.actor_name', null)->assertJsonPath('data.0.store.id', $store->id);
    $staff->getJson(MOVEMENTS.'/'.$list->json('data.0.id'))->assertOk()->assertJsonPath('data', $list->json('data.0'));

    $count = fn (string $query): int => count($staff->getJson(MOVEMENTS."?store_id={$store->id}&{$query}")->assertOk()->json('data'));
    expect($count('types[]=damage'))->toBe(1)->and($count('types[]=damage&types[]=receive'))->toBe(3)->and($count("pack_size_id={$bread->pack_size_id}"))->toBe(1)
        ->and($count('search=atta'))->toBe(2)->and($count('search='.strtolower($number)))->toBe(1)->and($count('search=nothing'))->toBe(0)
        ->and($count('actor_id='.$list->json('data.0.actor_id')))->toBe(1);

    $first = $staff->getJson(MOVEMENTS."?store_id={$store->id}&per_page=2")->assertJsonCount(2, 'data');
    $staff->getJson(MOVEMENTS."?store_id={$store->id}&per_page=2&cursor=".$first->json('meta.next_cursor'))->assertJsonCount(1, 'data')->assertJsonPath('meta.next_cursor', null);
});

it('goes back 7 days, or 30 for one product, and further when asked', function (): void {
    [$store, $staff] = [priceStore(), stockStaff('admin')];
    $this->travelTo(now()->subDays(20));
    $item = stockWith($store, packOf(), 10);
    $this->travelBack();
    $url = MOVEMENTS."?store_id={$store->id}";
    $day = fn (int $ago): string => now('Asia/Kolkata')->subDays($ago)->format('Y-m-d');
    $staff->getJson($url)->assertJsonCount(0, 'data');
    $staff->getJson("{$url}&pack_size_id={$item->pack_size_id}")->assertJsonCount(1, 'data');
    $staff->getJson("{$url}&from={$day(20)}&to={$day(20)}")->assertJsonCount(1, 'data');
    $staff->getJson("{$url}&from={$day(89)}")->assertOk();
    $staff->getJson("{$url}&from={$day(90)}")->assertStatus(400);
    $staff->getJson("{$url}&from={$day(365)}&pack_size_id={$item->pack_size_id}")->assertOk();
    $staff->getJson("{$url}&from={$day(366)}&pack_size_id={$item->pack_size_id}")->assertStatus(400);
    $staff->getJson("{$url}&types[]=gift")->assertStatus(400);
});
