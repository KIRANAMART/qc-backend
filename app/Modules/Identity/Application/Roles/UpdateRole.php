<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Roles;

use App\Modules\Identity\Application\Access\PermissionCatalog;
use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\DB;

/**
 * PATCH /admin/v1/access/roles/{id}: rename or change the matrix of a custom role. System roles and
 * roles you hold are read-only. Holders get the new permissions on their next request.
 */
final class UpdateRole
{
    public function __construct(
        private readonly GrantGuard $guard,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(StaffUser $actor, Role $role, RoleData $data): Role
    {
        if ($role->is_system) {
            throw RoleException::systemRoleReadOnly();
        }
        if ($role->users()->whereKey($actor->id)->exists()) {
            throw RoleException::ownRole();
        }

        $permissions = PermissionCatalog::withImpliedView($data->permissions);
        $this->guard->permissions($actor, $permissions);

        return DB::transaction(function () use ($actor, $role, $data, $permissions): Role {
            $before = $role->permissionCodes();
            $changes = [];
            foreach (['name' => $data->name, 'description' => $data->description, 'scope_level' => $data->scopeLevel->value] as $field => $value) {
                $current = $field === 'scope_level' ? $role->scope_level->value : $role->getAttribute($field);
                if ($current !== $value) {
                    $changes[$field] = ['from' => $current, 'to' => $value];
                }
            }
            if ($before !== $permissions) {
                $changes['permissions'] = ['from' => $before, 'to' => $permissions];
            }

            $role->fill(['name' => $data->name, 'description' => $data->description, 'scope_level' => $data->scopeLevel])->save();
            $role->syncPermissions($permissions);

            if ($changes !== []) {
                $this->audit->record($actor, 'role.updated', 'role', $role->id, $changes);
            }

            return $role;
        });
    }
}
