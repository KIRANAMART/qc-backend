<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Modules\Identity\Application\VendorAuth\SendVendorPasswordLink;
use App\Modules\Identity\Application\VendorAuth\VendorAudit;
use App\Modules\Identity\Domain\Enums\VendorRole;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Makes the one owner login of a vendor and sends the set-password SMS. Called by vendor onboarding
 * (VND module, later) and by `php artisan identity:create-vendor-owner` for local testing.
 */
final class CreateVendorOwner
{
    public function __construct(
        private readonly SendVendorPasswordLink $sendLink,
        private readonly VendorAudit $audit,
    ) {}

    public function __invoke(string $vendorId, string $name, string $phone, ?string $email = null): VendorUser
    {
        return DB::transaction(function () use ($vendorId, $name, $phone, $email): VendorUser {
            if (VendorUser::query()->where('vendor_id', $vendorId)->where('role', VendorRole::Owner->value)->exists()) {
                throw VendorStaffException::ownerExists();
            }

            $owner = new VendorUser(['vendor_id' => $vendorId, 'name' => $name, 'phone' => $phone, 'email' => $email, 'role' => VendorRole::Owner]);
            $owner->password = Str::password(40);
            $owner->status = VendorUserStatus::Invited;
            $owner->forceFill(['invited_at' => now()])->save();

            $this->audit->record(null, 'vendor_user.created', $owner, after: ['name' => $name, 'phone' => $phone, 'email' => $email, 'role' => VendorRole::Owner->value]);
            ($this->sendLink)($owner, SendVendorPasswordLink::INVITE);

            return $owner;
        });
    }
}
