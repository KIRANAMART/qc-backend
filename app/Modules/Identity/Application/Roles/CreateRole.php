<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Roles;

use App\Modules\Identity\Application\Access\PermissionCatalog;
use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * POST /admin/v1/access/roles: a custom role (also used for "Duplicate" of a system role).
 * Any action implies view; you can only grant permissions you hold.
 */
final class CreateRole
{
    public function __construct(
        private readonly GrantGuard $guard,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(StaffUser $actor, RoleData $data): Role
    {
        $permissions = PermissionCatalog::withImpliedView($data->permissions);
        $this->guard->permissions($actor, $permissions);

        return DB::transaction(function () use ($actor, $data, $permissions): Role {
            $role = Role::query()->create([
                'code' => $this->uniqueCode($data->name),
                'name' => $data->name,
                'description' => $data->description,
                'is_system' => false,
                'scope_level' => $data->scopeLevel,
            ]);
            $role->syncPermissions($permissions);

            $this->audit->record($actor, 'role.created', 'role', $role->id, [
                'name' => ['from' => null, 'to' => $role->name],
                'scope_level' => ['from' => null, 'to' => $data->scopeLevel->value],
                'permissions' => ['from' => [], 'to' => $permissions],
            ]);

            return $role;
        });
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::limit(Str::slug($name, '_'), 50, '') ?: 'role';
        $code = $base;
        for ($i = 2; Role::query()->where('code', $code)->exists(); $i++) {
            $code = "{$base}_{$i}";
        }

        return $code;
    }
}
