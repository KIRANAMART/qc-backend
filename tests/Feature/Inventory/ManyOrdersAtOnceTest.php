<?php

declare(strict_types=1);

use App\Modules\Inventory\Contracts\Stock\StockOrder;
use App\Modules\Inventory\Contracts\Stock\StockRefused;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockReservation;
use App\Support\Outbox\OutboxMessage;
use Illuminate\Support\Facades\DB;
use Tests\Support\CommitsForReal;

/*
 * KAN-503, acceptance criterion 1: orders at the same moment never sell a piece twice. Real processes with their own connections.
 */

require_once __DIR__.'/../../Support/reservations.php';

uses(CommitsForReal::class);

beforeEach(function (): void {
    // Straight in the table: a product, a city and a store are not needed for this question.
    $this->items = StockItem::factory()->count(2)->create(['on_hand' => 5, 'counted_at' => now()])->sortBy('id')->values();
});

afterEach(function (): void {
    StockReservation::query()->delete();
    OutboxMessage::query()->delete();
    StockItem::query()->delete();
});

/**
 * Runs each order in its own process, all at the same moment.
 *
 * @param  list<StockOrder>  $orders
 * @return array<int, int> how the processes ended (0 = reserved, 1 = refused, 2 = error) => how many
 */
function atOnce(array $orders): array
{
    // A child must not share the connection of its parent.
    DB::disconnect();
    $start = microtime(true) + 0.5;
    $children = [];
    foreach ($orders as $order) {
        $pid = pcntl_fork();
        if ($pid === 0) {
            $end = 2;
            try {
                DB::select('select 1');
                usleep((int) max(0, ($start - microtime(true)) * 1e6));
                reserve($order);
                $end = 0;
            } catch (StockRefused) {
                $end = 1;
            } catch (Throwable $e) {
                fwrite(STDERR, $e->getMessage()."\n");
            }
            DB::disconnect();
            // Ends here, without the clean-up of the test run, which belongs to the parent.
            pcntl_exec('/bin/sh', ['-c', "exit {$end}"]);
        }
        $children[] = $pid;
    }
    $ends = [];
    foreach ($children as $pid) {
        pcntl_waitpid($pid, $status);
        $ends[pcntl_wexitstatus($status)] = ($ends[pcntl_wexitstatus($status)] ?? 0) + 1;
    }
    ksort($ends);

    return $ends;
}

it('never sells more than there is', function (): void {
    [$first, $second] = $this->items->all();
    // Half of them name the goods the other way round, which must not block the others for ever.
    $orders = array_map(fn (int $i): StockOrder => $i % 2 === 0 ? newOrder(pieces($first, 1), pieces($second, 1)) : newOrder(pieces($second, 1), pieces($first, 1)), range(1, 12));
    expect(atOnce($orders))->toBe([0 => 5, 1 => 7])
        ->and(stockOf($first))->toBe([5, 5])->and(stockOf($second))->toBe([5, 5])
        ->and(StockReservation::query()->count())->toBe(5);
});

it('reserves once when the same order comes several times', function (): void {
    $order = newOrder(pieces($this->items[0], 2));
    expect(atOnce(array_fill(0, 6, $order)))->toBe([0 => 6])->and(stockOf($this->items[0]))->toBe([5, 2])->and(StockReservation::query()->count())->toBe(1);
});
