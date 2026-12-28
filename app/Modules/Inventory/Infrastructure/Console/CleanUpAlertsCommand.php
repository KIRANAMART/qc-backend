<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Console;

use App\Modules\Inventory\Application\Alerts\CleanUpAlerts;
use Illuminate\Console\Command;

/** php artisan inventory:clean-up-alerts, every night (routes/console.php). Safe to run again at any time. */
final class CleanUpAlertsCommand extends Command
{
    protected $signature = 'inventory:clean-up-alerts';

    protected $description = 'Delete finished back in stock messages and keep only their number';

    public function handle(CleanUpAlerts $cleanUp): int
    {
        $this->info("{$cleanUp()} product(s) of stores have new numbers.");

        return self::SUCCESS;
    }
}
