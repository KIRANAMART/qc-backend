<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Roles;

use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;

/**
 * No privilege escalation: an admin can only grant permissions they hold and scope levels up to their
 * own. Super admin passes everything. Used by role create/edit and by access assignment.
 */
final class GrantGuard
{
    public function __construct(private readonly ResolvesStaffAccess $access) {}

    /** @param  list<string>  $permissions */
    public function permissions(StaffUser $actor, array $permissions): void
    {
        $access = $this->access->for($actor);
        if (! $access->hasRole(Role::SUPER_ADMIN) && array_diff($permissions, $access->permissions) !== []) {
            throw RoleException::permissionNotHeld();
        }
    }

    public function role(StaffUser $actor, Role $role): void
    {
        $access = $this->access->for($actor);
        if ($access->hasRole(Role::SUPER_ADMIN)) {
            return;
        }

        if ($role->scope_level->isWiderThan($access->scope()->level)) {
            throw RoleException::scopeNotHeld();
        }
        $this->permissions($actor, $role->permissionCodes());
    }
}
