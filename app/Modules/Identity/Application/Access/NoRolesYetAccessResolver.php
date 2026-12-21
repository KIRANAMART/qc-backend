<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Domain\Models\StaffUser;

/**
 * Placeholder until roles and permissions exist (IAM-B3, KAN-160): no roles, no permissions,
 * so the admin web shows nothing a user is not allowed to see. IAM-B3 binds the real resolver.
 */
final class NoRolesYetAccessResolver implements ResolvesStaffAccess
{
    public function for(StaffUser $user): StaffAccess
    {
        return new StaffAccess;
    }
}
