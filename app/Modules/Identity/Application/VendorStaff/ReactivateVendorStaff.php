<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Modules\Identity\Application\VendorAuth\SendVendorPasswordLink;
use App\Modules\Identity\Application\VendorAuth\VendorAudit;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Support\Facades\DB;

/**
 * POST /vendor/v1/access/staff/{id}/reactivate: the owner lets a deactivated staff member sign in again
 * (counts towards the 20-staff limit). Someone who never set a password gets a new invite instead.
 */
final class ReactivateVendorStaff
{
    public function __construct(
        private readonly StaffLimit $limit,
        private readonly SendVendorPasswordLink $sendLink,
        private readonly VendorAudit $audit,
    ) {}

    public function __invoke(VendorUser $owner, VendorUser $user): VendorUser
    {
        return DB::transaction(function () use ($owner, $user): VendorUser {
            /** @var VendorUser $user */
            $user = VendorUser::query()->lockForUpdate()->findOrFail($user->id);

            if ($user->status !== VendorUserStatus::Inactive) {
                throw VendorStaffException::notInactive();
            }
            $this->limit->ensureRoomFor($user->vendor_id);

            $neverSetPassword = $user->password_changed_at === null;
            $user->status = $neverSetPassword ? VendorUserStatus::Invited : VendorUserStatus::Active;
            $user->forceFill(['deactivated_at' => null, 'deactivation_reason' => null])->save();

            if ($neverSetPassword) {
                ($this->sendLink)($user, SendVendorPasswordLink::INVITE);
            }

            $this->audit->record($owner, 'vendor_user.reactivated', $user, ['status' => VendorUserStatus::Inactive->value], ['status' => $user->status->value]);

            return $user;
        });
    }
}
