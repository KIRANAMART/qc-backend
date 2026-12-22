<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Modules\Identity\Application\VendorAuth\SendVendorPasswordLink;
use App\Modules\Identity\Contracts\InvitesVendorOwner;
use App\Modules\Identity\Domain\Enums\VendorRole;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Support\Facades\DB;

final class InviteVendorOwnerAgain implements InvitesVendorOwner
{
    public function __construct(private readonly SendVendorPasswordLink $sendLink) {}

    public function inviteAgain(string $vendorId): void
    {
        DB::transaction(function () use ($vendorId): void {
            $owner = VendorUser::query()
                ->where('vendor_id', $vendorId)
                ->where('role', VendorRole::Owner)
                ->lockForUpdate()
                ->first();

            if ($owner?->status !== VendorUserStatus::Invited) {
                throw VendorStaffException::ownerNotInvited();
            }

            $owner->forceFill(['invited_at' => now()])->save();
            ($this->sendLink)($owner, SendVendorPasswordLink::OWNER_INVITE);
        });
    }
}
