<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Users;

use App\Modules\Identity\Application\Users\DeactivateStaffUser;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Requests\Admin\Users\DeactivateStaffUserRequest;
use App\Modules\Identity\Http\Resources\StaffUserResource;

/**
 * @tags Staff users
 */
final class DeactivateStaffUserController
{
    /**
     * Deactivate a staff user.
     *
     * Blocks sign-in and signs the user out on every device. A reason is required; you cannot
     * deactivate yourself (409 CANNOT_DEACTIVATE_SELF). Needs permission access.users.delete.
     */
    public function __invoke(DeactivateStaffUserRequest $request, StaffUser $staffUser, DeactivateStaffUser $deactivate): StaffUserResource
    {
        /** @var StaffUser $actor */
        $actor = $request->user('staff');

        return new StaffUserResource($deactivate($actor, $staffUser, trim((string) $request->validated('reason'))));
    }
}
