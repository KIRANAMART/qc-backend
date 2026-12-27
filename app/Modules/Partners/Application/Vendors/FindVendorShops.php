<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Partners\Contracts\VendorShop;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Stores\Contracts\Cities\FindsCities;

final class FindVendorShops implements FindsVendorShops
{
    public function __construct(private readonly FindsCities $cities) {}

    public function byIds(array $vendorIds): array
    {
        $vendors = Vendor::query()->findMany(array_values(array_unique($vendorIds)));
        $cities = $this->cities->byIds(array_values($vendors->pluck('city_id')->unique()->all()));

        return $vendors->mapWithKeys(fn (Vendor $vendor): array => [$vendor->id => new VendorShop(
            id: $vendor->id,
            number: $vendor->displayNumber(),
            name: $vendor->shop_name,
            cityName: ($cities[$vendor->city_id] ?? null)?->name,
            active: $vendor->status === VendorStatus::Active,
            sells: $vendor->sells,
            usesOwnLocations: $vendor->delivery_mode->usesOwnLocations(),
        )])->all();
    }

    public function idsByName(string $part): array
    {
        return array_values(Vendor::query()
            ->whereRaw('lower(shop_name) like ?', ['%'.addcslashes(mb_strtolower($part), '%_\\').'%'])
            ->pluck('id')->all());
    }

    public function locationIds(string $vendorId): array
    {
        return array_values(VendorLocation::query()->where('vendor_id', $vendorId)->orderBy('id')->pluck('id')->all());
    }
}
