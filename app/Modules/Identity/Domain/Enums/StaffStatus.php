<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Enums;

/**
 * invited: created by an admin, has not set a password yet (IAM-W2 invite link, 48 h).
 * active: can sign in. inactive: deactivated by an admin, cannot sign in.
 */
enum StaffStatus: string
{
    case Invited = 'invited';
    case Active = 'active';
    case Inactive = 'inactive';
}
