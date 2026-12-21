<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Domain\Models\Permission;
use App\Modules\Identity\Domain\Models\Role;
use Illuminate\Support\Facades\DB;

/**
 * Makes the database match PermissionCatalog and SystemRoles: adds new permission codes, removes
 * stale ones (and their grants), creates the system roles and resets their permissions.
 * Idempotent. Runs in the KAN-160 migration and via `php artisan identity:sync-access`.
 */
final class SyncAccessCatalog
{
    /** @return array{permissions: int, system_roles: int} */
    public function __invoke(): array
    {
        return DB::transaction(function (): array {
            $rows = PermissionCatalog::all();
            Permission::query()->upsert($rows, ['code'], ['module', 'entry', 'action', 'sort']);
            Permission::query()->whereNotIn('code', array_column($rows, 'code'))->delete();

            $definitions = SystemRoles::definitions();
            foreach ($definitions as $code => $definition) {
                $role = Role::query()->firstOrNew(['code' => $code]);
                $role->fill([
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'is_system' => true,
                    'scope_level' => $definition['scope'],
                ])->save();
                $role->syncPermissions(SystemRoles::expand($definition['patterns']));
            }

            return ['permissions' => count($rows), 'system_roles' => count($definitions)];
        });
    }
}
