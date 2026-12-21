<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Domain\Models\StaffUser;

/** Loads roles, permissions and scope for GET /auth/me. Roles and permissions arrive with IAM-B3. */
interface ResolvesStaffAccess
{
    public function for(StaffUser $user): StaffAccess;
}
