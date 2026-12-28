<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Console;

use App\Modules\Inventory\Application\Stock\CheckLedger;
use Illuminate\Console\Command;
use RuntimeException;

/** php artisan inventory:check-ledger, every night (routes/console.php). It only reports: nobody corrects stock without a movement. */
final class CheckLedgerCommand extends Command
{
    protected $signature = 'inventory:check-ledger';

    protected $description = 'Check that the stock on hand is the sum of all movements and of all batches';

    public function handle(CheckLedger $check): int
    {
        $wrong = $check();
        if ($wrong === []) {
            $this->info('The stock on hand is the sum of all movements and batches everywhere.');

            return self::SUCCESS;
        }
        foreach (array_slice($wrong, 0, 50) as $row) {
            $place = $row['store_id'] === null ? "location of a vendor {$row['location_id']}" : "store {$row['store_id']}";
            $this->error("Stock item {$row['stock_item_id']} ({$place}, pack size {$row['pack_size_id']}): {$row['on_hand']} on hand, {$row['ledger']} in the ledger, {$row['batches']} in batches");
        }
        report(new RuntimeException(count($wrong).' stock item(s) differ from their movements. First: '.json_encode($wrong[0])));

        return self::FAILURE;
    }
}
