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

    /** @return list<string> ids of all approved vendors, also suspended ones (KAN-442) */
    public function allIds(): array;

    /** @return list<string> ids of the vendors with this text in their shop name */
    public function idsByName(string $part): array;

    /** @return list<string> ids of the active vendors of a city that keep their stock in our dark stores */
    public function idsWithStockInDarkStores(string $cityId): array;

    /** @return list<string> ids of the locations the vendor has now, also closed ones */
    public function locationIds(string $vendorId): array;

    /** @return array<string, string> location id => name, A to Z, also closed ones; a name is there once (KAN-502) */
    public function locationNames(string $vendorId): array;
}
