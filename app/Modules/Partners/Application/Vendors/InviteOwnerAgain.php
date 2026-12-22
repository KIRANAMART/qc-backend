<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Identity\Contracts\InvitesVendorOwner;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/partners/vendors/{id}/resend-owner-invite: for an owner who never set a password. */
final class InviteOwnerAgain
{
    public function __construct(
        private readonly InvitesVendorOwner $owners,
        private readonly VendorAudit $audit,
    ) {}

    public function __invoke(Vendor $vendor): Vendor
    {
        return DB::transaction(function () use ($vendor): Vendor {
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($vendor->id);

            if ($vendor->status === VendorStatus::Suspended) {
                throw VendorException::inviteWhileSuspended();
            }

            $this->owners->inviteAgain($vendor->id);
            $this->audit->record('owner_invite_resent', $vendor);

            return $vendor;
        });
    }
}
