<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Users;

use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Resources\StaffUserResource;

/**
 * @tags Staff users
 */
final class ShowStaffUserController
{
    /**
     * Show a staff user.
     *
     * Needs permission access.users.view.
     */
    public function __invoke(StaffUser $staffUser): StaffUserResource
    {
        return new StaffUserResource($staffUser);
    }
}
