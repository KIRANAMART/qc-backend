<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/**
 * The staff member behind the current request, for other modules (KAN-260): who made a change, and
 * may they see this field. Endpoints themselves are protected by the staff.permission middleware.
 */
interface CurrentStaffMember
{
    /** Null for jobs, commands and when nobody is signed in. */
    public function id(): ?string;

    public function name(): ?string;

    /** False when nobody is signed in. */
    public function can(string $permission): bool;

    /** They may also decide about their own work, where others need a second person (KAN-500). */
    public function isSuperAdmin(): bool;
}
