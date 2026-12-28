<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-500 / KAN-530: stock counts and the approval of differences.
 */

require_once __DIR__.'/../../Support/inventory.php';

uses(RefreshDatabase::class);

it('counts blind, and adds the differences after somebody else approved them', function (): void {
    $store = priceStore();
    [$atta, $bread, $curd] = [packOf(20000, name: 'Atta'), packOf(4000, name: 'Bread'), packOf(name: 'Curd')];
    [$one, $two, $three] = [stockWith($store, $atta, 10), stockWith($store, $bread, 10), stockWith($store, $curd, 10)];
    $manager = stockStaff('store_manager', $store, name: 'Asha Rao');
    $count = $manager->postJson(COUNTS, ['store_id' => $store->id, 'scope' => 'store'])->assertCreated()
        ->assertJsonPath('data.title', 'Whole store')->assertJsonPath('data.status', 'counting')->assertJsonPath('data.products', 3)->assertJsonPath('data.counted', 0)->json('data.id');

    countPieces($manager, $count, $atta, 7)->assertOk()->assertJsonPath('data.counted', 7)->assertJsonPath('data.expected', null)->assertJsonPath('data.difference', null)->assertJsonPath('data.is_large', null);
    countPieces($manager, $count, $bread, 12)->assertOk();
    countPieces($manager, $count, $curd, 10)->assertOk();
    $manager->getJson(COUNTS."/{$count}")->assertJsonPath('data.counted', 3)->assertJsonPath('data.differences', null);
    $manager->getJson(COUNTS."/{$count}/lines?show=differences")->assertStatus(400);

    $manager->postJson(COUNTS."/{$count}/finish")->assertOk()->assertJsonPath('data.status', 'to_review')
        ->assertJsonPath('data.differences', ['products' => 2, 'missing_pieces' => 3, 'extra_pieces' => 2, 'missing_paise' => 60000, 'extra_paise' => 8000, 'without_value' => 0]);
    expect(stockOf($one))->toBe([10, 0]);
    // The store goes on selling.
    moveStock($one, -2);

    $boss = stockStaff('city_head', $store->city, name: 'Ravi Kumar');
    $lines = $boss->getJson(COUNTS."/{$count}/lines")->assertOk();
    expect($lines->json('data.*.pack_size.product.name'))->toBe(['Atta', 'Bread', 'Curd'])->and($lines->json('data.*.difference'))->toBe([-3, 2, 0])
        ->and($lines->json('data.*.difference_paise'))->toBe([-60000, 8000, null])->and($lines->json('data.*.is_large'))->toBe([true, false, false]);
    expect($boss->getJson(COUNTS."/{$count}/lines?show=as_expected")->json('data.*.pack_size.product.name'))->toBe(['Curd']);
    $boss->postJson(COUNTS."/{$count}/approve")->assertOk()->assertJsonPath('data.status', 'finished')->assertJsonPath('data.decided_by_name', 'Ravi Kumar')->assertJsonPath('data.counted_again_in', null);

    // 10 - 2 sold - 3 missing
    expect([stockOf($one)[0], stockOf($two)[0], stockOf($three)[0]])->toBe([5, 12, 10]);
    $movements = StockMovement::query()->where('type', 'count')->orderBy('seq')->get();
    expect($movements->map(fn (StockMovement $line): array => [$line->quantity, $line->actor_name, $line->approved_by_name])->all())->toBe([[-3, 'Asha Rao', 'Ravi Kumar'], [2, 'Asha Rao', 'Ravi Kumar']])
        ->and($movements[0]->ref_id)->toBe($count)
        ->and(array_slice(array_column(stockEvents(), 'movement_type'), -2))->toBe(['count', 'count']);
    $boss->postJson(COUNTS."/{$count}/approve")->assertStatus(409)->assertJsonPath('code', 'COUNT_ALREADY_DECIDED')->assertJsonPath('decided_by', 'Ravi Kumar');
    expectLedgerToMatch();
});

it('knows how many were expected at the moment of counting, also from a phone without network', function (): void {
    $store = priceStore();
    $size = packOf();
    $item = stockWith($store, $size, 10);
    $staff = stockStaff('admin');
    $this->travelTo(now()->addMinute());
    $count = startCount($staff, $store, $size);
    $this->travelTo(now()->addMinutes(3));
    $counted = now()->toIso8601String();
    $this->travelTo(now()->addMinutes(3));
    moveStock($item, -4);
    $this->travelTo(now()->addMinutes(3));

    countPieces($staff, $count, $size, 10, ['counted_at' => $counted])->assertOk();
    $line = StockCount::query()->findOrFail($count)->lines()->sole();
    expect([$line->counted, $line->expected])->toBe([10, 10]);
    // An older count that arrives later changes nothing, a newer one wins.
    countPieces($staff, $count, $size, 3, ['counted_at' => now()->subMinutes(8)->toIso8601String()])->assertOk()->assertJsonPath('data.counted', 10);
    countPieces($staff, $count, $size, 6)->assertOk();
    expect([$line->refresh()->counted, $line->expected])->toBe([6, 6]);
    // A clock in the future counts as now.
    countPieces($staff, $count, $size, 5, ['counted_at' => now()->addDay()->toIso8601String()])->assertOk();
    expect($line->refresh()->counted_at?->isFuture())->toBeFalse();
    countPieces($staff, $count, $size, null)->assertOk()->assertJsonPath('data.counted', null)->assertJsonPath('data.counted_at', null);
    foreach ([-1, 10000, 'many'] as $wrong) {
        $staff->putJson(COUNTS."/{$count}/lines/{$line->id}", ['counted' => $wrong])->assertStatus(400);
    }
});

it('finishes at once without differences', function (): void {
    $store = priceStore();
    [$atta, $bread] = [packOf(name: 'Atta'), packOf(name: 'Bread')];
    stockWith($store, $atta, 4);
    stockWith($store, $bread, 4);
    $staff = stockStaff('store_manager', $store);
    $count = startCount($staff, $store, $atta, $bread);
    $staff->postJson(COUNTS."/{$count}/finish")->assertStatus(409)->assertJsonPath('code', 'COUNT_NOTHING_COUNTED');
    countPieces($staff, $count, $atta, 4)->assertOk();
    $staff->postJson(COUNTS."/{$count}/finish")->assertStatus(409)->assertJsonPath('code', 'COUNT_NOT_COMPLETE')->assertJsonPath('left', 1);
    $staff->postJson(COUNTS."/{$count}/finish", ['leave_uncounted' => true])->assertOk()->assertJsonPath('data.status', 'finished')->assertJsonPath('data.decided_by_name', null)
        ->assertJsonPath('data.differences.products', 0);
    $staff->putJson(COUNTS."/{$count}/lines/".countLines($staff, $count)[$atta->sku], ['counted' => 3])->assertStatus(409)->assertJsonPath('code', 'COUNT_NOT_COUNTING');
    // Both are free for the next count.
    startCount($staff, $store, $atta, $bread);
    expect(StockMovement::query()->where('type', 'count')->count())->toBe(0);
});

it('puts a product into one open count only', function (): void {
    $store = priceStore();
    [$atta, $bread, $curd] = [packOf(name: 'Atta'), packOf(name: 'Bread'), packOf(name: 'Curd')];
    foreach ([$atta, $bread, $curd] as $size) {
        stockWith($store, $size, 5);
    }
    $staff = stockStaff('admin', name: 'Asha Rao');
    $count = startCount($staff, $store, $atta, $bread);
    $number = $staff->getJson(COUNTS."/{$count}")->json('data.number');
    $staff->getJson(COUNTS."/size?store_id={$store->id}&scope=store")->assertOk()->assertJsonPath('data.products', 3)->assertJsonPath('data.minutes', 2)
        ->assertJsonPath('data.overlap.number', $number)->assertJsonPath('data.overlap.products', 2)->assertJsonPath('data.open_counts', 1);
    $staff->postJson(COUNTS, ['store_id' => $store->id, 'scope' => 'store'])->assertStatus(409)->assertJsonPath('code', 'COUNT_OVERLAPS')->assertJsonPath('count.number', $number)
        ->assertJsonPath('count.started_by_name', 'Asha Rao');
    // Another store is not in the way.
    startCount($staff, priceStore(), $atta);

    $other = startCount($staff, $store, $curd);
    $staff->postJson(COUNTS."/{$other}/lines", ['pack_size_id' => $atta->id])->assertStatus(409)->assertJsonPath('code', 'COUNT_OVERLAPS');
    // What was left out is free as soon as the other count goes to the review; what was counted is not.
    countPieces($staff, $count, $atta, 1)->assertOk();
    $staff->postJson(COUNTS."/{$count}/finish", ['leave_uncounted' => true])->assertJsonPath('data.status', 'to_review');
    $staff->postJson(COUNTS."/{$other}/lines", ['pack_size_id' => $bread->id])->assertOk();
    $staff->postJson(COUNTS."/{$other}/lines", ['pack_size_id' => $atta->id])->assertStatus(409);
});

it('adds a product that is on the shelf but not in the list', function (): void {
    $store = priceStore();
    [$atta, $bread] = [packOf(name: 'Atta'), packOf(4000, name: 'Bread')];
    $bread->update(['barcode' => '8901234567890']);
    stockWith($store, $atta, 5);
    $staff = stockStaff('admin');
    $count = startCount($staff, $store, $atta);
    $line = $staff->postJson(COUNTS."/{$count}/lines", ['barcode' => '8901234567890'])->assertOk()->assertJsonPath('data.pack_size.id', $bread->id)->json('data.id');
    $staff->postJson(COUNTS."/{$count}/lines", ['pack_size_id' => $bread->id])->assertOk()->assertJsonPath('data.id', $line);
    $staff->postJson(COUNTS."/{$count}/lines", ['barcode' => '890123456789'])->assertNotFound();
    $staff->postJson(COUNTS."/{$count}/lines")->assertStatus(400);

    countPieces($staff, $count, $atta, 5);
    countPieces($staff, $count, $bread, 6);
    $staff->postJson(COUNTS."/{$count}/finish")->assertJsonPath('data.differences.extra_pieces', 6);
    stockStaff('admin')->postJson(COUNTS."/{$count}/approve")->assertOk();
    $item = StockItem::ours()->where('store_id', $store->id)->where('pack_size_id', $bread->id)->sole();
    expect(stockOf($item))->toBe([6, 0]);
    expectLedgerToMatch();
});

it('starts a new store with all active products', function (): void {
    $store = priceStore();
    packOf(name: 'Atta');
    packOf(name: 'Bread', fields: ['status' => 'hidden']);
    $staff = stockStaff('admin');
    $staff->postJson(COUNTS, ['store_id' => $store->id, 'scope' => 'store'])->assertCreated()->assertJsonPath('data.products', 1);
});

it('counts categories with everything below them', function (): void {
    $store = priceStore();
    [$atta, $dal] = [packOf(name: 'Atta'), packOf(name: 'Dal')];
    stockWith($store, $atta, 1);
    stockWith($store, $dal, 1);
    $staff = stockStaff('admin');
    $category = $atta->product->category;
    $staff->postJson(COUNTS, ['store_id' => $store->id, 'scope' => 'categories', 'category_ids' => [$category->id]])->assertCreated()
        ->assertJsonPath('data.title', $category->name);
    $staff->postJson(COUNTS, ['store_id' => $store->id, 'scope' => 'categories', 'category_ids' => [$atta->id]])->assertNotFound();
    foreach ([['scope' => 'categories'], ['scope' => 'products'], ['scope' => 'all'], ['scope' => 'products', 'pack_size_ids' => array_fill(0, 201, $atta->id)]] as $body) {
        $staff->postJson(COUNTS, $body + ['store_id' => $store->id])->assertStatus(400);
    }
});

it('allows five open counts, and says when there is nothing to count', function (): void {
    $store = priceStore();
    $staff = stockStaff('admin');
    $staff->postJson(COUNTS, ['store_id' => $store->id, 'scope' => 'store'])->assertStatus(409)->assertJsonPath('code', 'COUNT_IS_EMPTY');
    foreach (['A', 'B', 'C', 'D', 'E'] as $name) {
        $last = startCount($staff, $store, packOf(name: "Product {$name}"));
    }
    $body = ['store_id' => $store->id, 'scope' => 'products', 'pack_size_ids' => [packOf(name: 'Product F')->id]];
    $staff->postJson(COUNTS, $body)->assertStatus(409)->assertJsonPath('code', 'COUNT_LIMIT_REACHED')->assertJsonPath('limit', 5);
    $staff->postJson(COUNTS."/{$last}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
    $staff->postJson(COUNTS."/{$last}/cancel")->assertStatus(409);
    $staff->postJson(COUNTS, $body)->assertCreated();
});

it('lets nobody who counted decide, except a super admin', function (): void {
    $store = priceStore();
    $size = packOf();
    stockWith($store, $size, 5);
    $review = function (StockStaff $staff) use ($store, $size): string {
        $count = startCount($staff, $store, $size);
        countPieces($staff, $count, $size, 1);
        $staff->postJson(COUNTS."/{$count}/finish")->assertOk();

        return $count;
    };
    $staff = stockStaff('admin');
    $count = $review($staff);
    $staff->getJson(COUNTS."/{$count}")->assertJsonPath('data.counted_by_you', true);
    $staff->postJson(COUNTS."/{$count}/approve")->assertForbidden()->assertJsonPath('code', 'COUNT_IS_YOURS');
    $staff->postJson(COUNTS."/{$count}/reject", ['reason' => 'Counted wrong'])->assertForbidden();
    $boss = stockStaff('super_admin');
    $boss->postJson(COUNTS."/{$count}/reject", ['reason' => 'Look in the back room'])->assertOk()->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.decision_note', 'Look in the back room');
    expect(StockItem::query()->sole()->on_hand)->toBe(5);
    $boss->postJson(COUNTS.'/'.$review($boss).'/approve')->assertOk();
    expect(StockItem::query()->sole()->on_hand)->toBe(1)->and(AuditEntry::query()->where('action', 'count.approved_own')->count())->toBe(1);
});

it('approves nothing when a difference would take reserved pieces', function (): void {
    $store = priceStore();
    [$atta, $bread] = [packOf(name: 'Atta'), packOf(name: 'Bread')];
    [$one, $two] = [stockWith($store, $atta, 10, reserved: 4), stockWith($store, $bread, 10)];
    $staff = stockStaff('admin');
    $count = startCount($staff, $store, $atta, $bread);
    countPieces($staff, $count, $atta, 3);
    countPieces($staff, $count, $bread, 8);
    $staff->postJson(COUNTS."/{$count}/finish")->assertOk();

    $boss = stockStaff('admin');
    $lines = countLines($boss, $count);
    $blocked = collect($boss->getJson(COUNTS."/{$count}/lines")->json('data'))->firstWhere('is_blocked', true);
    expect([$blocked['id'], $blocked['reserved']])->toBe([$lines[$atta->sku], 4]);
    $boss->postJson(COUNTS."/{$count}/approve")->assertStatus(409)->assertJsonPath('code', 'COUNT_LINES_BLOCKED')->assertJsonPath('lines.0.line_id', $lines[$atta->sku])->assertJsonPath('lines.0.reserved', 4);
    expect([stockOf($one)[0], stockOf($two)[0]])->toBe([10, 10]);

    // Counting that one again lets the other one through.
    $again = $boss->postJson(COUNTS."/{$count}/approve", ['recount_line_ids' => [$lines[$atta->sku]]])->assertOk()->assertJsonPath('data.status', 'finished')->json('data.counted_again_in');
    expect([stockOf($one)[0], stockOf($two)[0]])->toBe([10, 8]);
    $boss->getJson(COUNTS."/{$again['number']}")->assertOk()->assertJsonPath('data.status', 'counting')->assertJsonPath('data.products', 1)->assertJsonPath('data.again_of.id', $count);
    expect(collect($boss->getJson(COUNTS."/{$count}/lines")->json('data'))->pluck('recount', 'id')->all())->toBe([$lines[$atta->sku] => true, $lines[$bread->sku] => false]);
});

it('takes only lines with a difference for counting again', function (): void {
    $store = priceStore();
    [$atta, $bread] = [packOf(name: 'Atta'), packOf(name: 'Bread')];
    stockWith($store, $atta, 2);
    stockWith($store, $bread, 2);
    $staff = stockStaff('admin');
    $count = startCount($staff, $store, $atta, $bread);
    countPieces($staff, $count, $atta, 2);
    countPieces($staff, $count, $bread, 1);
    $staff->postJson(COUNTS."/{$count}/finish");
    $boss = stockStaff('admin');
    $boss->postJson(COUNTS."/{$count}/approve", ['recount_line_ids' => [countLines($boss, $count)[$atta->sku]]])->assertNotFound();
    // Everything again: nothing changes, and the count is done.
    $boss->postJson(COUNTS."/{$count}/approve", ['recount_line_ids' => [countLines($boss, $count)[$bread->sku]]])->assertOk();
    expect(StockMovement::query()->where('type', 'count')->count())->toBe(0);
});

it('lists open counts first and marks those nobody works on', function (): void {
    [$store, $staff] = [priceStore(), stockStaff('admin')];
    [$atta, $bread] = [packOf(name: 'Atta'), packOf(name: 'Bread')];
    $this->travelTo(now()->subDays(3));
    $open = startCount($staff, $store, $atta);
    $this->travelBack();
    $cancelled = startCount($staff, $store, $bread);
    $staff->postJson(COUNTS."/{$cancelled}/cancel")->assertOk();
    $list = $staff->getJson(COUNTS)->assertOk();
    expect($list->json('data.*.id'))->toBe([$open, $cancelled])->and($list->json('data.*.is_quiet'))->toBe([true, false])
        ->and($staff->getJson(COUNTS.'?status=cancelled')->json('data.*.id'))->toBe([$cancelled]);
    countPieces($staff, $open, $atta, 1);
    $staff->getJson(COUNTS."/{$open}")->assertJsonPath('data.is_quiet', false);
    expect($staff->getJson(COUNTS."/{$open}/lines?show=left")->json('data'))->toBe([])
        ->and($staff->getJson(COUNTS."/{$open}/lines?show=counted&search=att")->json('data'))->toHaveCount(1);
});
