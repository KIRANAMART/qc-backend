<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Console;

use App\Modules\Inventory\Application\Alerts\NoticeRestock;
use App\Modules\Inventory\Application\Alerts\SendDueAlerts;
use Illuminate\Console\Command;

/** php artisan inventory:send-stock-alerts, every minute (routes/console.php). Safe to run again at any time. */
final class SendStockAlertsCommand extends Command
{
    protected $signature = 'inventory:send-stock-alerts';

    protected $description = 'Tell customers who asked for it that a product is back in stock';

    public function handle(NoticeRestock $notice, SendDueAlerts $send): int
    {
        $this->info("{$notice()} to look at again, {$send()} customer(s) get a message.");

        return self::SUCCESS;
    }
}
