<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Modules\Identity\Application\VendorAuth\SendVendorPasswordLink;
use App\Modules\Identity\Application\VendorAuth\VendorAudit;
use App\Modules\Identity\Domain\Enums\VendorRole;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Makes the one owner login of a vendor and sends the set-password SMS. Called by vendor onboarding
 * (Partners module, through the CreatesVendorOwner contract) and by `php artisan identity:create-vendor-owner` for local testing.
 */
final class CreateVendorOwner
{
    public function __construct(
        private readonly SendVendorPasswordLink $sendLink,
        private readonly VendorAudit $audit,
    ) {}

    public function __invoke(string $vendorId, string $name, string $phone, ?string $email = null): VendorUser
    {
        try {
            return $this->create($vendorId, $name, $phone, $email);
        } catch (UniqueConstraintViolationException $e) {
            // Someone took the mobile or email between the check and the save.
            throw match (true) {
                str_contains($e->getMessage(), 'phone_unique') => VendorStaffException::phoneTaken(),
                str_contains($e->getMessage(), 'email_unique') => VendorStaffException::emailTaken(),
                default => VendorStaffException::ownerExists(),
            };
        }
    }

    private function create(string $vendorId, string $name, string $phone, ?string $email): VendorUser
    {
        return DB::transaction(function () use ($vendorId, $name, $phone, $email): VendorUser {
            if (VendorUser::query()->where('vendor_id', $vendorId)->where('role', VendorRole::Owner->value)->exists()) {
                throw VendorStaffException::ownerExists();
            }
            if (VendorUser::query()->where('phone', $phone)->exists()) {
                throw VendorStaffException::phoneTaken();
            }
            if ($email !== null && VendorUser::query()->where('email', $email)->exists()) {
                throw VendorStaffException::emailTaken();
            }

            $owner = new VendorUser(['vendor_id' => $vendorId, 'name' => $name, 'phone' => $phone, 'email' => $email, 'role' => VendorRole::Owner]);
            $owner->password = Str::password(40);
            $owner->status = VendorUserStatus::Invited;
            $owner->forceFill(['invited_at' => now()])->save();

            $this->audit->record(null, 'vendor_user.created', $owner, after: ['name' => $name, 'phone' => $phone, 'email' => $email, 'role' => VendorRole::Owner->value]);
            ($this->sendLink)($owner, SendVendorPasswordLink::OWNER_INVITE);

            return $owner;
        });
    }
}
