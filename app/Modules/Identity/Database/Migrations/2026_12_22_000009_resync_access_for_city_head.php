<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Access\SyncAccessCatalog;
use Illuminate\Database\Migrations\Migration;

/*
 * KAN-314: the system role city_head now holds partners.onboarding.view (doc 09), so city heads can read
 * the vendor applications of their city. Databases migrated before this get it here.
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
