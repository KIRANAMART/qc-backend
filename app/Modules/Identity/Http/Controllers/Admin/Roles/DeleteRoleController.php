<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Roles;

use App\Modules\Identity\Application\Roles\DeleteRole;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @tags Roles
 */
final class DeleteRoleController
{
    /**
     * Delete a custom role.
     *
     * Only custom roles with no staff users: system roles give 409 SYSTEM_ROLE_READ_ONLY, roles in use
     * 409 ROLE_IN_USE. Needs permission access.roles.delete.
     *
     * @status 204
     */
    public function __invoke(Request $request, Role $role, DeleteRole $delete): Response
    {
        /** @var StaffUser $actor */
        $actor = $request->user('staff');
        $delete($actor, $role);

        return response()->noContent();
    }
}
