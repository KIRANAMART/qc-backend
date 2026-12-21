<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Roles;

use App\Modules\Identity\Application\Roles\CreateRole;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Requests\Admin\Roles\CreateRoleRequest;
use App\Modules\Identity\Http\Resources\RoleResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Roles
 */
final class CreateRoleController
{
    /**
     * Create a custom role.
     *
     * Also used to duplicate a system role. Any action implies view. You can only grant permissions
     * you hold (403 PERMISSION_NOT_HELD). Needs permission access.roles.create.
     *
     * @status 201
     */
    public function __invoke(CreateRoleRequest $request, CreateRole $create): JsonResponse
    {
        /** @var StaffUser $actor */
        $actor = $request->user('staff');

        return (new RoleResource($create($actor, $request->roleData()), withPermissions: true))
            ->response()
            ->setStatusCode(201);
    }
}
