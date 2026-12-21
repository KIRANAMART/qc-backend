<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Enums;

/**
 * invited: added by the owner, has not set a password yet (SMS link, 48 h).
 * active: can sign in. inactive: deactivated by the owner, cannot sign in.
 */
enum VendorUserStatus: string
{
    case Invited = 'invited';
    case Active = 'active';
    case Inactive = 'inactive';
}
