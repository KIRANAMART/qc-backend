<?php

declare(strict_types=1);

namespace App\Modules\Partners\Contracts;

/** Shops of vendors, for other modules that only hold a vendor id (KAN-406). */
interface FindsVendorShops
{
    /**
     * @param  list<string>  $vendorIds
     * @return array<string, VendorShop> vendor id => shop; unknown ids are left out
     */
    public function byIds(array $vendorIds): array;

    /** @return list<string> ids of the vendors with this text in their shop name */
    public function idsByName(string $part): array;

    /** @return list<string> ids of the locations the vendor has now, also closed ones */
    public function locationIds(string $vendorId): array;
}
