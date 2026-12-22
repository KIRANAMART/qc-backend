<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/** Reads the logins of vendors for other modules (KAN-315). Vendors manage them in the vendor portal. */
interface FindsVendorPeople
{
    /** @return list<VendorPerson> owner first, then active, invited and inactive people, A to Z */
    public function ofVendor(string $vendorId): array;

    public function ownerOf(string $vendorId): ?VendorPerson;

    /** @param  string  $phone  +91XXXXXXXXXX, one login has one number */
    public function byPhone(string $phone): ?VendorPerson;

    /** @param  string  $phone  +91XXXXXXXXXX */
    public function vendorIdOfOwner(string $phone): ?string;
}
