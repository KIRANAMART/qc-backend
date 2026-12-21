<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Access\SyncAccessCatalog;
use Illuminate\Database\Migrations\Migration;

/*
 * KAN-260: the system role store_manager now holds stores.list.view, else managers can't open the
 * dark stores page. Databases migrated before this get it here (same as identity:sync-access).
 */
return new class extends Migration
{
    public function up(): void
    {
        app(SyncAccessCatalog::class)();
    }

    public function down(): void
    {
        // Nothing to undo: the catalog always follows the code.
    }
};
