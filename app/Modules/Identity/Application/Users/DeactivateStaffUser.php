<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Domain\Enums\StaffStatus;
use App\Modules\Identity\Domain\Models\StaffPasswordReset;
use App\Modules\Identity\Domain\Models\StaffSession;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\DB;

/**
 * POST /admin/v1/access/users/{id}/deactivate: block sign-in, sign out every device and cancel open
 * invite/reset links. A reason is required; nobody can deactivate themselves. No hard delete.
 * The last active super admin can't be deactivated (409 LAST_SUPER_ADMIN).
 */
final class DeactivateStaffUser
{
    public function __construct(
        private readonly AuditTrail $audit,
        private readonly LastSuperAdminGuard $lastSuperAdmin,
    ) {}

    public function __invoke(StaffUser $actor, StaffUser $user, string $reason): StaffUser
    {
        if ($actor->is($user)) {
            throw StaffUserException::cannotDeactivateSelf();
        }

        return DB::transaction(function () use ($actor, $user, $reason): StaffUser {
            $user = StaffUser::query()->lockForUpdate()->findOrFail($user->id);

            if ($user->status === StaffStatus::Inactive) {
                throw StaffUserException::alreadyInactive();
            }
            $this->lastSuperAdmin->ensureNotLast($user);

            $from = $user->status->value;
            $user->status = StaffStatus::Inactive;
            $user->forceFill(['deactivated_at' => now(), 'deactivation_reason' => $reason])->save();

            $user->sessions()->whereNull('revoked_at')->get()
                ->each(fn (StaffSession $session) => $session->revoke(StaffSession::REVOKED_DEACTIVATED));
            StaffPasswordReset::query()->where('staff_user_id', $user->id)->whereNull('used_at')->delete();

            $this->audit->change($actor, 'staff_user.deactivated', 'staff_user', $user->id,
                ['status' => ['from' => $from, 'to' => StaffStatus::Inactive->value]], $reason);

            return $user;
        });
    }
}
