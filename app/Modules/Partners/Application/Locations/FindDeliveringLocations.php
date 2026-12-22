<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Locations;

use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Stores\Contracts\Serviceability\FindsVendorLocations;
use App\Modules\Stores\Contracts\Serviceability\ServiceableVendorLocation;
use App\Support\Geo\GeoPoint;
use App\Support\Geo\PostgisPoint;
use Illuminate\Database\Eloquent\Builder;

/** Answers the Stores module: which vendor locations deliver to this place. Straight line from the pin, edge included. */
final class FindDeliveringLocations implements FindsVendorLocations
{
    public function deliveringTo(float $latitude, float $longitude): array
    {
        $point = PostgisPoint::encode(new GeoPoint($latitude, $longitude));

        $open = fn (Builder $vendor): Builder => $vendor
            ->where('status', VendorStatus::Active)
            ->whereIn('delivery_mode', array_filter(DeliveryMode::cases(), fn (DeliveryMode $mode): bool => $mode->usesOwnLocations()));

        return VendorLocation::query()
            ->open()
            ->with(['vendor', 'currentClosures'])
            ->whereHas('vendor', $open)
            // The fixed distance uses the index on location, the second one is the real rule.
            ->whereRaw('ST_DWithin(location, ?::geography, ?)', [$point, VendorLocation::MAX_RADIUS_KM * 1000])
            ->whereRaw('ST_DWithin(location, ?::geography, radius_km * 1000)', [$point])
            ->orderByRaw('ST_Distance(location, ?::geography), id', [$point])
            ->get()->toBase()
            ->map($this->describe(...))
            ->sortByDesc(fn (ServiceableVendorLocation $location): bool => $location->openNow)
            ->values()->all();
    }

    private function describe(VendorLocation $location): ServiceableVendorLocation
    {
        $now = $location->openingState();

        return new ServiceableVendorLocation(
            id: $location->id,
            vendorId: $location->vendor_id,
            shopName: $location->vendor->shop_name,
            cityId: $location->vendor->city_id,
            deliveryMinutes: (int) $location->delivery_minutes,
            openNow: $now !== null && $now->open,
            nextOpeningAt: $now?->opensAt,
            closureName: $now?->closureName,
        );
    }
}
