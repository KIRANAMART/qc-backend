<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Console;

use App\Modules\Catalog\Application\FileJobs\CleanUpFiles;
use Illuminate\Console\Command;

/** php artisan catalog:clean-up-files, every hour (routes/console.php). */
final class CleanUpFilesCommand extends Command
{
    protected $signature = 'catalog:clean-up-files';

    protected $description = 'Delete old import and export files and restart jobs that got lost';

    public function handle(CleanUpFiles $cleanUp): int
    {
        $counts = $cleanUp();
        $this->info("Deleted {$counts['uploads']} unfinished upload(s), the files of {$counts['files']} job(s) and {$counts['jobs']} old job(s), restarted {$counts['restarted']} job(s).");

        return self::SUCCESS;
    }
}
