<?php

declare(strict_types=1);

use App\Modules\Inventory\Contracts\Stock\CheckAvailability;
use App\Modules\Inventory\Contracts\Stock\CommitStock;
use App\Modules\Inventory\Contracts\Stock\PackStock;
use App\Modules\Inventory\Contracts\Stock\ReleaseStock;
use App\Modules\Inventory\Contracts\Stock\StockLine;
use App\Modules\Inventory\Contracts\Stock\StockOrder;
use App\Modules\Inventory\Contracts\Stock\StockRefused;
use App\Modules\Inventory\Contracts\Stock\StockReservationEnded;
use App\Modules\Inventory\Domain\Enums\ReservationStatus;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockReservation;
use App\Modules\Inventory\Domain\Models\StockReservationLine;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Str;

/*
 * KAN-536 and KAN-537: the pieces of an order, from the checkout to the packer.
 */

require_once __DIR__.'/../../Support/reservations.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    $this->store = ourStore();
    $this->atta = stockWith($this->store, packOf(name: 'Atta'), 8);
    $this->milk = stockWith($this->store, packOf(name: 'Milk'), 3);
});

it('says what a cart can have, without keeping anything', function (): void {
    $unknown = new StockLine(strtolower((string) Str::ulid()), null, $this->store->id, 1);
    $lines = app(CheckAvailability::class)->of([pieces($this->milk, 4), pieces($this->atta, 2), $unknown]);
    expect(array_map(fn ($line): array => [$line->available, $line->most, $line->isEnough()], $lines))->toBe([[3, 3, false], [8, 8, true], [0, 0, false]])
        ->and(app(CheckAvailability::class)->of([]))->toBe([])
        ->and(stockOf($this->milk))->toBe([3, 0]);
    // In another store the same pack size is another item.
    expect(app(CheckAvailability::class)->of([new StockLine($this->milk->pack_size_id, null, priceStore($this->store->city)->id, 1)])[0]->available)->toBe(0);

    stockWith($this->store, packOf(name: 'Rice'), 40);
    $rice = StockItem::query()->latest('id')->firstOrFail();
    expect(app(CheckAvailability::class)->of([pieces($rice, 11)])[0])->available->toBe(40)->most->toBe(10)->isEnough()->toBeFalse();
});

it('keeps the pieces 15 minutes while the customer pays, and until the packer comes once it is confirmed', function (): void {
    $order = newOrder(pieces($this->atta, 2), pieces($this->milk, 3));
    expect(reserve($order)->expiresAt?->getTimestamp())->toBe(now()->addMinutes(15)->getTimestamp())
        ->and(stockOf($this->atta))->toBe([8, 2])->and(stockOf($this->milk))->toBe([3, 3])
        ->and(shortLines(newOrder(pieces($this->milk, 1))))->toBe([['wanted' => 1, 'left' => 0, 'reason' => 'sold_out']]);

    app(CommitStock::class)->commit($order->orderId);
    app(CommitStock::class)->commit($order->orderId);
    $this->travel(2)->days();
    $this->artisan('inventory:release-unpaid')->assertSuccessful();
    expect(stockOf($this->milk))->toBe([3, 3])->and(reservationOf($order))->status->toBe(ReservationStatus::Committed)->expires_at->toBeNull();

    app(PackStock::class)->pack($order->orderId, [pieces($this->atta, 2), pieces($this->milk, 3)], null, 'Ravi Kumar');
    expect(stockOf($this->atta))->toBe([6, 0])->and(stockOf($this->milk))->toBe([0, 0])
        ->and(ledgerOf($this->milk))->toContain(['sale', -3, 0, 'Ravi Kumar'])
        ->and(reservationOf($order)->status)->toBe(ReservationStatus::Packed);
    expectLedgerToMatch();
});

it('reserves all lines or none, and names every short one with what is left', function (): void {
    stockWith($this->store, $rice = packOf(name: 'Rice'), 40);
    $rice = StockItem::query()->where('pack_size_id', $rice->id)->sole();
    $order = newOrder(pieces($this->atta, 2), pieces($this->milk, 5), pieces($rice, 12));
    expect(shortLines($order))->toBe([['wanted' => 5, 'left' => 3, 'reason' => 'not_enough_stock'], ['wanted' => 12, 'left' => 10, 'reason' => 'over_limit']])
        ->and(stockOf($this->atta))->toBe([8, 0])->and(StockReservation::query()->count())->toBe(0);

    // The same goods twice are one line.
    expect(shortLines(newOrder(pieces($this->milk, 2), pieces($this->milk, 2))))->toBe([['wanted' => 4, 'left' => 3, 'reason' => 'not_enough_stock']]);
    expect(shortLines(newOrder(pieces($this->milk, 2), pieces($this->milk, 1))))->toBe([]);
});

it('answers a second call for the same order like the first', function (): void {
    $order = newOrder(pieces($this->atta, 2));
    $first = reserve($order);
    $this->travel(5)->minutes();
    expect(reserve($order)->expiresAt)->toEqual($first->expiresAt)->and(stockOf($this->atta))->toBe([8, 2]);
    expect(fn () => reserve(new StockOrder($order->orderId, $order->orderNumber, $order->customerId, [pieces($this->atta, 3)])))->toThrow(LogicException::class);
    app(CommitStock::class)->commit($order->orderId);
    expect(reserve($order)->expiresAt)->toBeNull()->and(stockOf($this->atta))->toBe([8, 2]);
});

it('gives the pieces of unpaid orders back after 15 minutes', function (): void {
    [$late, $paid] = [newOrder(pieces($this->atta, 2), pieces($this->milk, 1)), newOrder(pieces($this->milk, 2))];
    reserve($late);
    reserve($paid);
    app(CommitStock::class)->commit($paid->orderId);
    $this->travel(14)->minutes();
    $this->artisan('inventory:release-unpaid')->assertSuccessful();
    expect(stockOf($this->atta))->toBe([8, 2]);

    $this->travel(1)->minutes();
    $this->artisan('inventory:release-unpaid')->expectsOutputToContain('1 order')->assertSuccessful();
    expect(stockOf($this->atta))->toBe([8, 0])->and(stockOf($this->milk))->toBe([3, 2])
        ->and(reservationOf($late)->status)->toBe(ReservationStatus::Expired)
        ->and(collect(stockEvents())->last()['available'])->toBe(1);
    $this->artisan('inventory:release-unpaid')->expectsOutputToContain('0 order')->assertSuccessful();
});

it('frees the other orders when one is broken', function (): void {
    Exceptions::fake();
    [$broken, $fine] = [newOrder(pieces($this->atta, 2)), newOrder(pieces($this->milk, 2))];
    reserve($broken);
    reserve($fine);
    // Somebody changed the number by hand.
    StockItem::query()->whereKey($this->atta->id)->update(['reserved' => 0]);
    $this->travel(16)->minutes();
    $this->artisan('inventory:release-unpaid')->assertSuccessful();
    expect(stockOf($this->milk))->toBe([3, 0])->and(reservationOf($broken)->status)->toBe(ReservationStatus::Held);
    Exceptions::assertReportedCount(1);
});

it('runs every minute', function (string $command): void {
    $this->artisan('schedule:list')->assertSuccessful();
    $event = collect(app(Schedule::class)->events())->first(fn ($event): bool => str_contains((string) $event->command, $command));
    expect($event)->not->toBeNull()->expression->toBe('* * * * *')->onOneServer->toBeTrue();
})->with(['inventory:release-unpaid', 'inventory:send-stock-alerts']);

it('takes a late payment if the pieces are still there', function (): void {
    [$lucky, $unlucky] = [newOrder(pieces($this->atta, 2)), newOrder(pieces($this->milk, 3))];
    reserve($lucky);
    reserve($unlucky);
    $this->travel(16)->minutes();
    $this->artisan('inventory:release-unpaid');
    reserve(newOrder(pieces($this->milk, 1)));

    app(CommitStock::class)->commit($lucky->orderId);
    expect(stockOf($this->atta))->toBe([8, 2])->and(reservationOf($lucky)->status)->toBe(ReservationStatus::Committed);
    expect(fn () => app(CommitStock::class)->commit($unlucky->orderId))->toThrow(StockRefused::class);
    expect(stockOf($this->milk))->toBe([3, 1])->and(reservationOf($unlucky)->status)->toBe(ReservationStatus::Expired);

    // The customer tries the payment again: a new 15 minutes.
    $this->travel(16)->minutes();
    $this->artisan('inventory:release-unpaid');
    expect(reserve($unlucky)->expiresAt?->getTimestamp())->toBe(now()->addMinutes(15)->getTimestamp())->and(stockOf($this->milk))->toBe([3, 3]);
});

it('gives everything back when an order is cancelled, once', function (): void {
    $release = app(ReleaseStock::class);
    $order = newOrder(pieces($this->atta, 2), pieces($this->milk, 3));
    reserve($order);
    app(CommitStock::class)->commit($order->orderId);
    expect($release->release($order->orderId))->toBeTrue()->and($release->release($order->orderId))->toBeFalse()
        ->and($release->release(strtolower((string) Str::ulid())))->toBeFalse()
        ->and(stockOf($this->atta))->toBe([8, 0])->and(stockOf($this->milk))->toBe([3, 0]);
    expect(fn () => reserve($order))->toThrow(StockReservationEnded::class)
        ->and(fn () => app(CommitStock::class)->commit($order->orderId))->toThrow(StockReservationEnded::class);

    // Cancelled after the 15 minutes: a payment that comes later must not bring it back.
    $second = newOrder(pieces($this->atta, 1));
    reserve($second);
    $this->travel(16)->minutes();
    $this->artisan('inventory:release-unpaid');
    expect($release->release($second->orderId))->toBeFalse()->and(fn () => app(CommitStock::class)->commit($second->orderId))->toThrow(StockReservationEnded::class);
});

it('packs an order in parts, and frees what is missing', function (): void {
    $pack = app(PackStock::class);
    $order = newOrder(pieces($this->atta, 3), pieces($this->milk, 2));
    reserve($order);
    expect(fn () => $pack->pack($order->orderId, [pieces($this->atta, 3)]))->toThrow(LogicException::class);
    app(CommitStock::class)->commit($order->orderId);

    // One of three could not be found.
    $pack->pack($order->orderId, [pieces($this->atta, 2)]);
    $pack->pack($order->orderId, [pieces($this->atta, 2)]);
    expect(stockOf($this->atta))->toBe([6, 0])->and(stockOf($this->milk))->toBe([3, 2])->and(reservationOf($order)->status)->toBe(ReservationStatus::Committed);
    expect(fn () => $pack->pack($order->orderId, [pieces($this->atta, 3)]))->toThrow(LogicException::class)
        ->and(fn () => $pack->pack($order->orderId, [pieces($this->milk, 3)]))->toThrow(LogicException::class);

    $pack->pack($order->orderId, [pieces($this->milk, 0)]);
    expect(stockOf($this->milk))->toBe([3, 0])->and(reservationOf($order)->status)->toBe(ReservationStatus::Packed)
        ->and(app(ReleaseStock::class)->release($order->orderId))->toBeFalse()
        ->and(StockReservationLine::query()->sum('held'))->toEqual(0);
    expectLedgerToMatch();
});

it('frees only what is not packed when an order is cancelled in between', function (): void {
    $order = newOrder(pieces($this->atta, 3), pieces($this->milk, 2));
    reserve($order);
    app(CommitStock::class)->commit($order->orderId);
    app(PackStock::class)->pack($order->orderId, [pieces($this->atta, 3)]);
    expect(app(ReleaseStock::class)->release($order->orderId))->toBeTrue()->and(stockOf($this->atta))->toBe([5, 0])->and(stockOf($this->milk))->toBe([3, 0]);
});

it('tells staff which orders keep the pieces', function (): void {
    [$paying, $confirmed] = [newOrder(pieces($this->atta, 1)), newOrder(pieces($this->atta, 2))];
    reserve($paying);
    reserve($confirmed);
    app(CommitStock::class)->commit($confirmed->orderId);
    $rows = stockStaff('admin')->getJson("/admin/v1/inventory/stock/{$this->atta->id}/reserved")->assertOk()->json('data');
    expect(array_map(fn (array $row): array => [$row['kind'], $row['reference_number'] ?? $row['number'] ?? null, $row['pieces'] ?? $row['quantity']], $rows))
        ->toBe([['payment', $paying->orderNumber, 1], ['order', $confirmed->orderNumber, 2]]);
});

it('keeps goods of vendors the same way', function (): void {
    $shop = shopNear($this->store->location);
    $curd = goods($shop, 'Curd');
    typeStock(vendorPortal($shop->vendor), $curd, 4);
    $item = shelfItem($curd);
    $order = newOrder(pieces($item, 3), pieces($this->milk, 1));
    reserve($order);
    expect(stockOf($item))->toBe([4, 3]);

    // Sold out by hand: no new orders, but the promised pieces can be packed.
    vendorPortal($shop->vendor)->postJson(MY_STOCK."/{$curd->id}/mark-sold-out")->assertNoContent();
    expect(shortLines(newOrder(pieces($item, 1))))->toBe([['wanted' => 1, 'left' => 0, 'reason' => 'sold_out']]);
    app(CommitStock::class)->commit($order->orderId);
    app(PackStock::class)->pack($order->orderId, [pieces($item, 3)]);
    expect(stockOf($item))->toBe([1, 0]);
});

it('writes off pieces that come back after the vendor stopped selling the product', function (): void {
    $shop = shopNear($this->store->location);
    $curd = goods($shop, 'Curd');
    typeStock(vendorPortal($shop->vendor), $curd, 4);
    $item = shelfItem($curd);
    $order = newOrder(pieces($item, 3));
    reserve($order);
    vendorPortal($shop->vendor)->deleteJson(LISTINGS."/{$curd->id}")->assertNoContent();
    expect(stockOf($item))->toBe([3, 3])->and($item->listing_id)->toBeNull();
    app(ReleaseStock::class)->release($order->orderId);
    expect(stockOf($item))->toBe([0, 0]);
    expectLedgerToMatch();
});
