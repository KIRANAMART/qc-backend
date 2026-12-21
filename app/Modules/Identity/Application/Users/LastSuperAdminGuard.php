<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

use App\Modules\Identity\Application\Roles\RoleException;
use App\Modules\Identity\Domain\Enums\StaffStatus;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;

/** The platform always keeps at least one active super admin (IAM-W2/W3). Call inside the write transaction. */
final class LastSuperAdminGuard
{
    public function ensureNotLast(StaffUser $user): void
    {
        $holders = StaffUser::query()
            ->where('status', StaffStatus::Active)
            ->whereHas('roles', fn ($q) => $q->where('code', Role::SUPER_ADMIN))
            ->lockForUpdate()
            ->pluck('id');

        if ($holders->count() === 1 && $holders->first() === $user->id) {
            throw RoleException::lastSuperAdmin();
        }
    }
}
