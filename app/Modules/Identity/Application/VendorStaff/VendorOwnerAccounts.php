<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Modules\Identity\Contracts\CreatesVendorOwner;

/** CreateVendorOwner for other modules, without showing them our model. */
final class VendorOwnerAccounts implements CreatesVendorOwner
{
    public function __construct(private readonly CreateVendorOwner $createOwner) {}

    public function create(string $vendorId, string $name, string $phone, ?string $email): string
    {
        return ($this->createOwner)($vendorId, $name, $phone, $email)->id;
    }
}
