<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Console;

use App\Modules\Identity\Application\Audit\ArchiveOldAuditEntries;
use Illuminate\Console\Command;

/**
 * Moves audit entries older than AUDIT_RETENTION_DAYS (default 365) to the archive disk (KAN-173).
 * Scheduled daily at 02:30 IST (routes/console.php).
 *
 *   php artisan identity:archive-audit --dry-run   # how many would move
 *   php artisan identity:archive-audit
 */
final class ArchiveAuditCommand extends Command
{
    protected $signature = 'identity:archive-audit {--dry-run : Only count the entries that would be archived}';

    protected $description = 'Archive audit entries older than the retention period and remove them from the table';

    public function handle(ArchiveOldAuditEntries $archive): int
    {
        $result = $archive((bool) $this->option('dry-run'));

        $this->info($this->option('dry-run')
            ? "{$result['archived']} audit entries are older than {$result['cutoff']} (dry run, nothing moved)."
            : "Archived {$result['archived']} audit entries older than {$result['cutoff']} into ".count($result['files']).' file(s).');

        return self::SUCCESS;
    }
}
