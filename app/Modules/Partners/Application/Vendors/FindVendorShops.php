<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Partners\Contracts\VendorShop;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use App\Support\OpeningHours\OpeningCalendar;

final class FindVendorShops implements FindsVendorShops
{
    public function __construct(private readonly FindsCities $cities) {}

    public function byIds(array $vendorIds): array
    {
        $vendors = Vendor::query()->findMany(array_values(array_unique($vendorIds)));
        $today = OpeningCalendar::today();
        $cities = $this->cities->byIds(array_values($vendors->pluck('city_id')->unique()->all()));

        return $vendors->mapWithKeys(fn (Vendor $vendor): array => [$vendor->id => new VendorShop(
            id: $vendor->id,
            number: $vendor->displayNumber(),
            name: $vendor->shop_name,
            cityId: $vendor->city_id,
            cityName: ($cities[$vendor->city_id] ?? null)?->name,
            active: $vendor->status === VendorStatus::Active,
            sells: $vendor->sells,
            usesOwnLocations: $vendor->delivery_mode->usesOwnLocations(),
            // The last day is included.
            drugLicenceValid: $vendor->drug_licence_number !== null && $vendor->drug_licence_valid_until?->toDateString() >= $today,
        )])->all();
    }

    public function allIds(): array
    {
        return array_values(Vendor::query()->orderBy('id')->pluck('id')->all());
    }

    public function idsByName(string $part): array
    {
        return array_values(Vendor::query()
            ->whereRaw('lower(shop_name) like ?', ['%'.addcslashes(mb_strtolower($part), '%_\\').'%'])
            ->pluck('id')->all());
    }

    public function idsWithStockInDarkStores(string $cityId): array
    {
        return array_values(Vendor::query()
            ->where('city_id', $cityId)
            ->where('status', VendorStatus::Active)
            ->where('delivery_mode', DeliveryMode::DarkStoreStock)
            ->pluck('id')->all());
    }

    public function locationIds(string $vendorId): array
    {
        return array_values(VendorLocation::query()->where('vendor_id', $vendorId)->orderBy('id')->pluck('id')->all());
    }

    public function locationNames(string $vendorId): array
    {
        return VendorLocation::query()->where('vendor_id', $vendorId)->orderBy('name')->pluck('name', 'id')->all();
    }
}
