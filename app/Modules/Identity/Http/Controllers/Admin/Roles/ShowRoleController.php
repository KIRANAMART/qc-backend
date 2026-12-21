<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Roles;

use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Http\Resources\RoleResource;

/**
 * @tags Roles
 */
final class ShowRoleController
{
    /**
     * Show a role with its permissions.
     *
     * Needs permission access.roles.view.
     */
    public function __invoke(Role $role): RoleResource
    {
        return new RoleResource($role, withPermissions: true);
    }
}
