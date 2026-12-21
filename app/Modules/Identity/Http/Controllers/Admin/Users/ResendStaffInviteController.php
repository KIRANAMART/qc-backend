<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Users;

use App\Modules\Identity\Application\Users\ResendStaffInvite;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Resources\StaffUserResource;
use Illuminate\Http\Request;

/**
 * @tags Staff users
 */
final class ResendStaffInviteController
{
    /**
     * Resend the invite email.
     *
     * Emails a new set-password link (48 h, single use) to a user who is still invited; the previous
     * link stops working. Any other status answers 409 STAFF_USER_NOT_INVITED. Needs permission
     * access.users.create.
     */
    public function __invoke(Request $request, StaffUser $staffUser, ResendStaffInvite $resend): StaffUserResource
    {
        /** @var StaffUser $actor */
        $actor = $request->user('staff');

        return new StaffUserResource($resend($actor, $staffUser));
    }
}
