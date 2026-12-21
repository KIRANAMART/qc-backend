<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Users;

use App\Modules\Identity\Application\Users\UpdateStaffUser;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Requests\Admin\Users\UpdateStaffUserRequest;
use App\Modules\Identity\Http\Resources\StaffUserResource;

/**
 * @tags Staff users
 */
final class UpdateStaffUserController
{
    /**
     * Update a staff user.
     *
     * Name, email and mobile. Needs permission access.users.edit.
     */
    public function __invoke(UpdateStaffUserRequest $request, StaffUser $staffUser, UpdateStaffUser $update): StaffUserResource
    {
        /** @var StaffUser $actor */
        $actor = $request->user('staff');

        return new StaffUserResource($update($actor, $staffUser, $request->staffUserData()));
    }
}
