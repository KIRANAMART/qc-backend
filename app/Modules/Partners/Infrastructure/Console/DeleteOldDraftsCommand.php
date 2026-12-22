<?php

declare(strict_types=1);

namespace App\Modules\Partners\Infrastructure\Console;

use App\Modules\Partners\Application\Registration\DeleteOldDrafts;
use Illuminate\Console\Command;

/** php artisan partners:delete-old-drafts, daily at 03:15 IST (routes/console.php). */
final class DeleteOldDraftsCommand extends Command
{
    protected $signature = 'partners:delete-old-drafts';

    protected $description = 'Delete vendor applications that were never sent, with their files, 30 days after the last save';

    public function handle(DeleteOldDrafts $delete): int
    {
        $deleted = $delete();
        $this->info("Deleted {$deleted['applications']} old draft(s), {$deleted['uploads']} unfinished upload(s) and {$deleted['sessions']} ended session(s).");

        return self::SUCCESS;
    }
}
