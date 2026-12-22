<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Http\Api\ProblemException;

/** Business rule errors of vendor staff management (problem+json codes). */
final class VendorStaffException extends ProblemException
{
    public static function limitReached(int $max): self
    {
        return new self(409, 'VENDOR_STAFF_LIMIT_REACHED', "A store can have at most {$max} active staff. Deactivate someone first.");
    }

    public static function ownerProtected(): self
    {
        return new self(409, 'VENDOR_OWNER_PROTECTED', 'The owner account cannot be changed or deactivated here. Contact KiranaMart support.');
    }

    public static function alreadyInactive(): self
    {
        return new self(409, 'VENDOR_STAFF_ALREADY_INACTIVE', 'This staff member is already deactivated.');
    }

    public static function notInactive(): self
    {
        return new self(409, 'VENDOR_STAFF_NOT_INACTIVE', 'Only a deactivated staff member can be reactivated.');
    }

    public static function phoneTaken(): self
    {
        return new self(409, 'VENDOR_LOGIN_PHONE_TAKEN', 'This mobile number already belongs to another vendor login.');
    }

    public static function emailTaken(): self
    {
        return new self(409, 'VENDOR_LOGIN_EMAIL_TAKEN', 'This email already belongs to another vendor login.');
    }

    public static function ownerNotInvited(): self
    {
        return new self(409, 'VENDOR_OWNER_NOT_INVITED', 'The owner has set a password already. They can use "Forgot password" on the sign-in page.');
    }

    public static function ownerExists(): self
    {
        return new self(409, 'VENDOR_OWNER_EXISTS', 'This vendor already has an owner.');
    }
}
