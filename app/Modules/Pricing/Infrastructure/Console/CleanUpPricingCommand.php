<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Infrastructure\Console;

use App\Modules\Pricing\Application\Files\CleanUpPricing;
use Illuminate\Console\Command;

/** php artisan pricing:clean-up, every hour (routes/console.php). */
final class CleanUpPricingCommand extends Command
{
    protected $signature = 'pricing:clean-up';

    protected $description = 'Delete old price files and restart price updates that got lost';

    public function handle(CleanUpPricing $cleanUp): int
    {
        $counts = $cleanUp();
        $this->info("Deleted {$counts['uploads']} unfinished upload(s), {$counts['files']} old file(s) and {$counts['removed']} from the list, restarted {$counts['restarted']} job(s).");

        return self::SUCCESS;
    }
}
