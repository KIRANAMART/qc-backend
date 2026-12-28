<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Console;

use App\Modules\Inventory\Application\StockFiles\CleanUpStockFiles;
use Illuminate\Console\Command;

/** php artisan inventory:clean-up-files, every hour (routes/console.php). */
final class CleanUpStockFilesCommand extends Command
{
    protected $signature = 'inventory:clean-up-files';

    protected $description = 'Delete old stock files of vendors and restart those a dead worker left behind';

    public function handle(CleanUpStockFiles $cleanUp): int
    {
        $counts = $cleanUp();
        $this->info("{$counts['uploads']} unfinished uploads, {$counts['files']} old files and {$counts['removed']} old entries deleted, {$counts['restarted']} restarted.");

        return self::SUCCESS;
    }
}
