<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Console;

use App\Modules\Inventory\Application\Reservations\ReleaseUnpaid;
use Illuminate\Console\Command;

/** php artisan inventory:release-unpaid, every minute (routes/console.php). Safe to run again at any time. */
final class ReleaseUnpaidCommand extends Command
{
    protected $signature = 'inventory:release-unpaid';

    protected $description = 'Give back the pieces of orders that were not paid in time';

    public function handle(ReleaseUnpaid $release): int
    {
        $this->info("{$release()} order(s) gave their pieces back.");

        return self::SUCCESS;
    }
}
