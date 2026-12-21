<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Modules\Identity\Application\VendorAuth\SendVendorPasswordLink;
use App\Modules\Identity\Application\VendorAuth\VendorAudit;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Support\Facades\DB;

/**
 * PATCH /vendor/v1/access/staff/{id}: the owner changes name, mobile, email or role (manager/packer)
 * of a staff member. The owner account itself is changed through support (409 VENDOR_OWNER_PROTECTED).
 * A new mobile number becomes the new login id at once. If the person has not set a password yet, the
 * invite goes to the new number and the link sent to the old number stops working (KAN-175).
 */
final class UpdateVendorStaff
{
    public function __construct(
        private readonly SendVendorPasswordLink $sendLink,
        private readonly VendorAudit $audit,
    ) {}

    public function __invoke(VendorUser $owner, VendorUser $user, VendorStaffData $data): VendorUser
    {
        if ($user->isOwner()) {
            throw VendorStaffException::ownerProtected();
        }

        return DB::transaction(function () use ($owner, $user, $data): VendorUser {
            $before = ['name' => $user->name, 'phone' => $user->phone, 'email' => $user->email, 'role' => $user->role->value];

            $user->fill($data->toArray())->save();

            if ($user->status === VendorUserStatus::Invited && $user->phone !== $before['phone']) {
                ($this->sendLink)($user, SendVendorPasswordLink::INVITE);
            }

            $this->audit->record($owner, 'vendor_user.updated', $user, $before, $data->toArray());

            return $user;
        });
    }
}
