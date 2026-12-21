<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Console;

use App\Modules\Identity\Application\Access\SyncAccessCatalog;
use Illuminate\Console\Command;

/**
 * Re-syncs permission codes and the 6 system roles after the module registry changes.
 *
 *   php artisan identity:sync-access
 */
final class SyncAccessCommand extends Command
{
    protected $signature = 'identity:sync-access';

    protected $description = 'Sync permission codes and system roles from PermissionCatalog';

    public function handle(SyncAccessCatalog $sync): int
    {
        $result = $sync();
        $this->info("Synced {$result['permissions']} permissions and {$result['system_roles']} system roles.");

        return self::SUCCESS;
    }
}
