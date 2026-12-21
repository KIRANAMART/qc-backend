<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Users;

use App\Modules\Identity\Application\Users\CreateStaffUser;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Requests\Admin\Users\CreateStaffUserRequest;
use App\Modules\Identity\Http\Resources\StaffUserResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Staff users
 */
final class CreateStaffUserController
{
    /**
     * Create a staff user.
     *
     * The user starts as "invited" and gets an email with a set-password link (48 hours, single use).
     * Optional role_ids and scope (same rules as PUT /access/users/{id}/access); without a scope the
     * user gets your scope. Needs permission access.users.create.
     *
     * @status 201
     */
    public function __invoke(CreateStaffUserRequest $request, CreateStaffUser $create): JsonResponse
    {
        /** @var StaffUser $actor */
        $actor = $request->user('staff');

        return (new StaffUserResource($create($actor, $request->staffUserData(), $request->roleIds(), $request->accessScope())))
            ->response()
            ->setStatusCode(201);
    }
}
