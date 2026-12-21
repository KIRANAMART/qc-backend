<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Roles;

use App\Modules\Identity\Application\Roles\UpdateRole;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Requests\Admin\Roles\UpdateRoleRequest;
use App\Modules\Identity\Http\Resources\RoleResource;

/**
 * @tags Roles
 */
final class UpdateRoleController
{
    /**
     * Update a custom role.
     *
     * Name, description, scope level and permission matrix (full list). System roles are read-only
     * (409 SYSTEM_ROLE_READ_ONLY) and you can't edit a role you hold (409 CANNOT_EDIT_OWN_ROLE).
     * Holders get the change on their next request. Needs permission access.roles.edit.
     */
    public function __invoke(UpdateRoleRequest $request, Role $role, UpdateRole $update): RoleResource
    {
        /** @var StaffUser $actor */
        $actor = $request->user('staff');

        return new RoleResource($update($actor, $role, $request->roleData()), withPermissions: true);
    }
}
