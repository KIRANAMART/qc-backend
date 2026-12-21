<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Modules\Identity\Application\VendorAuth\VendorAudit;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorPasswordReset;
use App\Modules\Identity\Domain\Models\VendorSession;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Support\Facades\DB;

/**
 * POST /vendor/v1/access/staff/{id}/deactivate: the owner blocks sign-in of a staff member, signs them out
 * on every device and cancels open links. A reason is required. No hard delete. The owner can't be
 * deactivated here (that is also "no self-deactivate").
 */
final class DeactivateVendorStaff
{
    public function __construct(private readonly VendorAudit $audit) {}

    public function __invoke(VendorUser $owner, VendorUser $user, string $reason): VendorUser
    {
        if ($user->isOwner()) {
            throw VendorStaffException::ownerProtected();
        }

        return DB::transaction(function () use ($owner, $user, $reason): VendorUser {
            /** @var VendorUser $user */
            $user = VendorUser::query()->lockForUpdate()->findOrFail($user->id);

            if ($user->status === VendorUserStatus::Inactive) {
                throw VendorStaffException::alreadyInactive();
            }

            $from = $user->status->value;
            $user->status = VendorUserStatus::Inactive;
            $user->forceFill(['deactivated_at' => now(), 'deactivation_reason' => $reason])->save();

            $user->sessions()->whereNull('revoked_at')->get()
                ->each(fn (VendorSession $session) => $session->revoke(VendorSession::REVOKED_DEACTIVATED));
            VendorPasswordReset::query()->where('vendor_user_id', $user->id)->whereNull('used_at')->delete();

            $this->audit->record($owner, 'vendor_user.deactivated', $user, ['status' => $from], ['status' => VendorUserStatus::Inactive->value], $reason);

            return $user;
        });
    }
}
