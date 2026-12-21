<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Modules\Identity\Application\VendorAuth\SendVendorPasswordLink;
use App\Modules\Identity\Application\VendorAuth\VendorAudit;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * POST /vendor/v1/access/staff: the owner adds a manager or packer to their own vendor.
 * The new user is "invited" and gets an SMS set-password link (48 h); the owner never sets passwords.
 * The vendor id is the owner's, never a value from the request.
 */
final class CreateVendorStaff
{
    public function __construct(
        private readonly StaffLimit $limit,
        private readonly SendVendorPasswordLink $sendLink,
        private readonly VendorAudit $audit,
    ) {}

    public function __invoke(VendorUser $owner, VendorStaffData $data): VendorUser
    {
        return DB::transaction(function () use ($owner, $data): VendorUser {
            $this->limit->ensureRoomFor($owner->vendor_id);

            $user = new VendorUser($data->toArray());
            $user->vendor_id = $owner->vendor_id;
            // Random unusable password: nobody knows it, the invite link replaces it.
            $user->password = Str::password(40);
            $user->status = VendorUserStatus::Invited;
            $user->forceFill(['invited_by' => $owner->id, 'invited_at' => now()])->save();

            $this->audit->record($owner, 'vendor_user.created', $user, after: $data->toArray());
            ($this->sendLink)($user, SendVendorPasswordLink::INVITE);

            return $user;
        });
    }
}
