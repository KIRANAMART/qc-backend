<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Console;

use App\Modules\Catalog\Application\Media\CleanUpMedia;
use Illuminate\Console\Command;

/** php artisan catalog:clean-up-media, every hour (routes/console.php). */
final class CleanUpMediaCommand extends Command
{
    protected $signature = 'catalog:clean-up-media';

    protected $description = 'Delete picture uploads nobody finished and restart resize jobs that got lost';

    public function handle(CleanUpMedia $cleanUp): int
    {
        $counts = $cleanUp();
        $this->info("Deleted {$counts['uploads']} unfinished upload(s), restarted {$counts['images']} resize job(s).");

        return self::SUCCESS;
    }
}
