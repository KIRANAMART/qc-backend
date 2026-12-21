<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Domain\Enums\StaffStatus;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\DB;

/**
 * POST /admin/v1/access/users/{id}/reactivate: allow sign-in again with the old password.
 * A user who never set a password goes back to "invited" and gets a fresh invite link.
 */
final class ReactivateStaffUser
{
    public function __construct(
        private readonly SendStaffInvite $sendInvite,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(StaffUser $actor, StaffUser $user): StaffUser
    {
        return DB::transaction(function () use ($actor, $user): StaffUser {
            $user = StaffUser::query()->lockForUpdate()->findOrFail($user->id);

            if ($user->status !== StaffStatus::Inactive) {
                throw StaffUserException::notInactive();
            }

            $neverSetPassword = $user->password_changed_at === null;
            $user->status = $neverSetPassword ? StaffStatus::Invited : StaffStatus::Active;
            $user->forceFill([
                'deactivated_at' => null,
                'deactivation_reason' => null,
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();

            if ($neverSetPassword) {
                ($this->sendInvite)($user);
            }

            $this->audit->change($actor, 'staff_user.reactivated', 'staff_user', $user->id,
                ['status' => ['from' => StaffStatus::Inactive->value, 'to' => $user->status->value]]);

            return $user;
        });
    }
}
