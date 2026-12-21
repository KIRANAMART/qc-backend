<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Roles;

use App\Modules\Identity\Application\Roles\ListRoles;
use App\Modules\Identity\Http\Resources\RoleResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Roles
 */
final class ListRolesController
{
    /**
     * List roles.
     *
     * System roles first, then custom roles by name, each with its number of staff users.
     * Needs permission access.roles.view.
     */
    public function __invoke(ListRoles $list): AnonymousResourceCollection
    {
        return RoleResource::collection($list());
    }
}
