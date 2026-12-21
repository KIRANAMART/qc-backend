<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Users;

use App\Modules\Identity\Application\Users\ReactivateStaffUser;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Resources\StaffUserResource;
use Illuminate\Http\Request;

/**
 * @tags Staff users
 */
final class ReactivateStaffUserController
{
    /**
     * Reactivate a staff user.
     *
     * The user can sign in again with their old password (or gets a new invite if they never set one).
     * Needs permission access.users.delete.
     */
    public function __invoke(Request $request, StaffUser $staffUser, ReactivateStaffUser $reactivate): StaffUserResource
    {
        /** @var StaffUser $actor */
        $actor = $request->user('staff');

        return new StaffUserResource($reactivate($actor, $staffUser));
    }
}
