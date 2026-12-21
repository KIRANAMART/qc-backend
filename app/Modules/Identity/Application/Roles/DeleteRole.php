<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Roles;

use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\DB;

/** DELETE /admin/v1/access/roles/{id}: only custom roles with no staff users. */
final class DeleteRole
{
    public function __construct(private readonly AuditTrail $audit) {}

    public function __invoke(StaffUser $actor, Role $role): void
    {
        if ($role->is_system) {
            throw RoleException::systemRoleReadOnly();
        }

        $users = $role->users()->count();
        if ($users > 0) {
            throw RoleException::inUse($users);
        }

        DB::transaction(function () use ($actor, $role): void {
            $this->audit->record($actor, 'role.deleted', 'role', $role->id, [
                'name' => ['from' => $role->name, 'to' => null],
                'permissions' => ['from' => $role->permissionCodes(), 'to' => []],
            ]);
            $role->delete();
        });
    }
}
