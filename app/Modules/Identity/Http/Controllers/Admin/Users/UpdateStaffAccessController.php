<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Users;

use App\Modules\Identity\Application\Users\AssignStaffAccess;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Requests\Admin\Users\UpdateStaffAccessRequest;
use App\Modules\Identity\Http\Resources\StaffUserResource;

/**
 * @tags Staff users
 */
final class UpdateStaffAccessController
{
    /**
     * Set roles and scope of a staff user.
     *
     * Replaces the user's roles and data scope (platform = all cities, city, stores of one city).
     * You can't change your own access (409 CANNOT_EDIT_OWN_ACCESS), give roles with permissions you
     * don't hold (403 PERMISSION_NOT_HELD) or a scope outside yours (403 SCOPE_NOT_HELD); the scope
     * can't be wider than the roles allow (409 SCOPE_WIDER_THAN_ROLE) and the last super admin keeps
     * the role (409 LAST_SUPER_ADMIN). Applies on the user's next request. Needs permission
     * access.scope.edit.
     */
    public function __invoke(UpdateStaffAccessRequest $request, StaffUser $staffUser, AssignStaffAccess $assign): StaffUserResource
    {
        /** @var StaffUser $actor */
        $actor = $request->user('staff');

        return new StaffUserResource($assign($actor, $staffUser, $request->roleIds(), $request->accessScope()));
    }
}
