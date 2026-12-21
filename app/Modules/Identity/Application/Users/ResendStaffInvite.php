<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Domain\Enums\StaffStatus;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\DB;

/**
 * POST /admin/v1/access/users/{id}/resend-invite (KAN-171): a fresh set-password link for a user who is
 * still "invited" (the first link expired or got lost). The old link stops working (SendStaffInvite
 * deletes unused links), so only the newest email works.
 */
final class ResendStaffInvite
{
    public function __construct(
        private readonly SendStaffInvite $sendInvite,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(StaffUser $actor, StaffUser $user): StaffUser
    {
        return DB::transaction(function () use ($actor, $user): StaffUser {
            $user = StaffUser::query()->lockForUpdate()->findOrFail($user->id);

            if ($user->status !== StaffStatus::Invited) {
                throw StaffUserException::notInvited();
            }

            ($this->sendInvite)($user);
            $this->audit->change($actor, 'staff_user.invite_resent', 'staff_user', $user->id, []);

            return $user;
        });
    }
}
