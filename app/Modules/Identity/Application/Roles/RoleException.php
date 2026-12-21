<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Roles;

use App\Http\Api\ProblemException;

/** Business rule errors of roles and access assignment (problem+json codes, doc 07). */
final class RoleException extends ProblemException
{
    public static function systemRoleReadOnly(): self
    {
        return new self(409, 'SYSTEM_ROLE_READ_ONLY', 'System roles cannot be changed or deleted. Duplicate it instead.');
    }

    public static function inUse(int $users): self
    {
        return new self(409, 'ROLE_IN_USE', "This role is assigned to {$users} staff user(s). Remove it from them first.");
    }

    public static function ownRole(): self
    {
        return new self(409, 'CANNOT_EDIT_OWN_ROLE', 'You cannot change a role you hold.');
    }

    public static function ownAccess(): self
    {
        return new self(409, 'CANNOT_EDIT_OWN_ACCESS', 'You cannot change your own roles or scope.');
    }

    public static function permissionNotHeld(): self
    {
        return new self(403, 'PERMISSION_NOT_HELD', 'You can only grant permissions you have yourself.');
    }

    public static function scopeNotHeld(): self
    {
        return new self(403, 'SCOPE_NOT_HELD', 'You can only give access inside your own scope.');
    }

    public static function scopeWiderThanRoles(): self
    {
        return new self(409, 'SCOPE_WIDER_THAN_ROLE', 'The scope is wider than the roles allow. Pick a narrower scope.');
    }

    public static function lastSuperAdmin(): self
    {
        return new self(409, 'LAST_SUPER_ADMIN', 'This is the last active super admin. Make someone else super admin first.');
    }
}
