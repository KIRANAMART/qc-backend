<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use Illuminate\Support\Carbon;

/** A login of a vendor, for other modules (KAN-315). */
final readonly class VendorPerson
{
    /**
     * @param  'owner'|'manager'|'packer'  $role
     * @param  'invited'|'active'|'inactive'  $status  invited = never set a password
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $role,
        public string $phone,
        public ?string $email,
        public string $status,
        /** Only for status invited: the set-password link no longer works. */
        public bool $inviteExpired,
        public ?Carbon $invitedAt,
        public ?Carbon $lastLoginAt,
    ) {}
}
