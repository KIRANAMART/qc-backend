<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Auth;

use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Resources\StaffProfileResource;
use Illuminate\Http\Request;

/**
 * @tags Auth
 */
final class ShowCurrentStaffController
{
    /**
     * Current staff member.
     *
     * Profile, roles, permissions and data scope of the signed-in staff member.
     */
    public function __invoke(Request $request, ResolvesStaffAccess $access): StaffProfileResource
    {
        /** @var StaffUser $user */
        $user = $request->user('staff');

        return new StaffProfileResource($user, $access->for($user));
    }
}
