<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

use App\Modules\Identity\Application\Access\AccessScope;
use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Domain\Enums\StaffStatus;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * POST /admin/v1/access/users: create an invited staff user and email the set-password link.
 * Admins never choose a password; until the link is used the account cannot sign in.
 * Roles and scope are optional here (same rules as AssignStaffAccess); without a scope the new user
 * gets the creator's scope.
 */
final class CreateStaffUser
{
    public function __construct(
        private readonly SendStaffInvite $sendInvite,
        private readonly AuditTrail $audit,
        private readonly AssignStaffAccess $assignAccess,
        private readonly ResolvesStaffAccess $access,
    ) {}

    /** @param  list<string>  $roleIds */
    public function __invoke(StaffUser $actor, StaffUserData $data, array $roleIds = [], ?AccessScope $scope = null): StaffUser
    {
        $scope ??= $this->access->for($actor)->scope();

        return DB::transaction(function () use ($actor, $data, $roleIds, $scope): StaffUser {
            $user = new StaffUser($data->toArray());
            // Random unusable password: nobody knows it, the invite link replaces it.
            $user->password = Str::password(40);
            $user->status = StaffStatus::Invited;
            $user->forceFill(['invited_by' => $actor->id, 'invited_at' => now()])->save();

            $changes = [];
            foreach ($data->toArray() as $field => $value) {
                $changes[$field] = ['from' => null, 'to' => $value];
            }
            $this->audit->change($actor, 'staff_user.created', 'staff_user', $user->id, $changes);
            ($this->assignAccess)($actor, $user, $roleIds, $scope, isNewUser: true);

            ($this->sendInvite)($user);

            return $user;
        });
    }
}
