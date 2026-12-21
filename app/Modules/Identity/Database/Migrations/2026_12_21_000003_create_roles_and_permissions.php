<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Access\SyncAccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Roles, permissions and access scope (KAN-160, IAM-B3).
 *   permissions: one row per <module>.<entry>.<action>, synced from PermissionCatalog
 *   roles: 6 protected system roles + custom roles; scope_level = the widest scope a holder may get
 *   staff_users.scope_*: the data a staff member sees (platform = all cities, city, stores)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.permissions', function (Blueprint $table): void {
            $table->string('code', 120)->primary();
            $table->string('module', 40);
            $table->string('entry', 40);
            $table->string('action', 20);
            $table->unsignedSmallInteger('sort');
        });

        Schema::create('identity.roles', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('code', 60)->unique();
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->boolean('is_system')->default(false);
            $table->string('scope_level', 10);
            $table->timestampsTz();
        });
        DB::statement('CREATE UNIQUE INDEX roles_name_lower_unique ON identity.roles (lower(name))');

        Schema::create('identity.role_permissions', function (Blueprint $table): void {
            $table->foreignUlid('role_id')->constrained('identity.roles')->cascadeOnDelete();
            $table->string('permission_code', 120);
            $table->foreign('permission_code')->references('code')->on('identity.permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_code']);
        });

        Schema::create('identity.staff_user_roles', function (Blueprint $table): void {
            $table->foreignUlid('staff_user_id')->constrained('identity.staff_users')->cascadeOnDelete();
            $table->foreignUlid('role_id')->constrained('identity.roles')->restrictOnDelete();
            $table->primary(['staff_user_id', 'role_id']);
            $table->index('role_id');
        });

        Schema::table('identity.staff_users', function (Blueprint $table): void {
            // Existing staff (made with identity:create-staff) keep platform scope.
            $table->string('scope_level', 10)->default('platform');
            // City and store ids live in the Stores module: no foreign keys across modules.
            $table->jsonb('scope_city_ids')->default('[]');
            $table->jsonb('scope_store_ids')->default('[]');
        });

        app(SyncAccessCatalog::class)();
    }

    public function down(): void
    {
        Schema::table('identity.staff_users', function (Blueprint $table): void {
            $table->dropColumn(['scope_level', 'scope_city_ids', 'scope_store_ids']);
        });
        Schema::dropIfExists('identity.staff_user_roles');
        Schema::dropIfExists('identity.role_permissions');
        Schema::dropIfExists('identity.roles');
        Schema::dropIfExists('identity.permissions');
    }
};
