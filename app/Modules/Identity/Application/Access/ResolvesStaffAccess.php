<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Domain\Models\StaffUser;

/** Loads roles, permissions and scope of a staff member (GET /auth/me, staff.permission middleware). */
interface ResolvesStaffAccess
{
    public function for(StaffUser $user): StaffAccess;
}
