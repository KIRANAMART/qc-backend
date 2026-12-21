<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

use App\Http\Api\ProblemException;

/** Business rule errors of staff user management (problem+json codes, doc 07). */
final class StaffUserException extends ProblemException
{
    public static function cannotDeactivateSelf(): self
    {
        return new self(409, 'CANNOT_DEACTIVATE_SELF', 'You cannot deactivate your own account.');
    }

    public static function alreadyInactive(): self
    {
        return new self(409, 'STAFF_USER_ALREADY_INACTIVE', 'This staff user is already deactivated.');
    }

    public static function notInactive(): self
    {
        return new self(409, 'STAFF_USER_NOT_INACTIVE', 'Only a deactivated staff user can be reactivated.');
    }

    public static function notInvited(): self
    {
        return new self(409, 'STAFF_USER_NOT_INVITED', 'Only a staff user who has not set a password yet can get a new invite.');
    }
}
