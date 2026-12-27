<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Serviceability;

use App\Modules\Stores\Application\Stores\StoreRules;
use App\Modules\Stores\Application\Timings\LoadClosedDays;
use App\Modules\Stores\Contracts\Serviceability\ChecksServiceability;
use App\Modules\Stores\Contracts\Serviceability\FindsVendorLocations;
use App\Modules\Stores\Contracts\Serviceability\NearestCity;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use App\Modules\Stores\Contracts\Serviceability\ServiceableStore;
use App\Modules\Stores\Contracts\Serviceability\ServiceableVendorLocation;
use App\Modules\Stores\Domain\Enums\CityStatus;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Geo\GeoPoint;
use App\Support\Geo\PostgisPoint;
use App\Support\OpeningHours\OpeningCalendar;
use Illuminate\Database\Eloquent\Builder;

/**
 * To order, all must be true: a service area covers the point, its city is live, the store is switched
 * on, the time is inside its hours and there is no holiday closure today (STR-W3, STR-W4). Vendor locations
 * have their own circles and hours, and need a live city too (KAN-317).
 */
final class CheckServiceability implements ChecksServiceability
{
    public function __construct(
        private readonly LoadClosedDays $closedDays,
        private readonly FindsVendorLocations $vendors,
        private readonly int $etaMinutes,
    ) {}

    public function at(float $latitude, float $longitude): Serviceability
    {
        return $this->ownStores(new GeoPoint($latitude, $longitude))
            ->withVendorLocations($this->vendorLocations($latitude, $longitude));
    }

    /** What people next to this store get, whatever its area is. */
    public function atStore(DarkStore $store): Serviceability
    {
        return $this->fromStore($store)
            ->withVendorLocations($this->vendorLocations($store->location->latitude, $store->location->longitude));
    }

    /** @return list<ServiceableVendorLocation> */
    private function vendorLocations(float $latitude, float $longitude): array
    {
        $locations = $this->vendors->deliveringTo($latitude, $longitude);
        if ($locations === []) {
            return [];
        }

        $cities = array_unique(array_map(fn (ServiceableVendorLocation $location): string => $location->cityId, $locations));
        $live = City::query()->whereKey($cities)->where('status', CityStatus::Live)->pluck('id')->all();

        return array_values(array_filter($locations,
            fn (ServiceableVendorLocation $location): bool => in_array($location->cityId, $live, true)));
    }

    private function ownStores(GeoPoint $point): Serviceability
    {
        $store = $this->storeCovering($point);

        if ($store !== null) {
            return $store->city->status === CityStatus::Live
                ? $this->fromStore($store)
                : Serviceability::comingSoon(self::describe($store->city));
        }

        $city = $this->cityAround($point);

        return $city?->status === CityStatus::ComingSoon
            ? Serviceability::comingSoon(self::describe($city))
            : Serviceability::outside($city === null ? null : self::describe($city));
    }

    private function fromStore(DarkStore $store): Serviceability
    {
        $serves = new ServiceableStore($store->id, $store->name, $store->city_id);
        $city = self::describe($store->city);

        // Switched off by staff: it opens again only by hand, so the hours say nothing.
        if ($store->status !== StoreStatus::Open || $store->timings === null) {
            return Serviceability::closed($serves, $city, null, null);
        }

        $now = (new OpeningCalendar($store->timings->week, ($this->closedDays)($store->id)))->at(now());

        return $now->open
            ? Serviceability::open($serves, $city, $this->etaMinutes)
            : Serviceability::closed($serves, $city, $now->opensAt, $now->closureName);
    }

    /**
     * The store whose area has this point. A store that never opened serves nobody yet. On the shared
     * border of two areas an open store wins, then the nearer one.
     */
    private function storeCovering(GeoPoint $point): ?DarkStore
    {
        $wkb = PostgisPoint::encode($point);

        return DarkStore::query()
            ->with(['city', 'timings'])
            ->whereHas('serviceArea', fn (Builder $area) => $area->whereRaw('ST_Intersects(boundary, ?::geometry)', [$wkb]))
            ->where('status', '<>', StoreStatus::Setup)
            ->orderByRaw('(status = ?) desc, ST_Distance(location, ?::geography)', [StoreStatus::Open->value, $wkb])
            ->first();
    }

    /** The nearest city centre, as far as a store of that city may be. */
    private function cityAround(GeoPoint $point): ?City
    {
        $distance = 'ST_Distance(ST_SetSRID(ST_MakePoint(longitude, latitude), 4326)::geography, ?::geography)';
        $wkb = PostgisPoint::encode($point);

        return City::query()
            ->whereRaw("{$distance} <= ?", [$wkb, StoreRules::MAX_KM_FROM_CITY_CENTRE * 1000])
            ->orderByRaw($distance, [$wkb])
            ->first();
    }

    private static function describe(City $city): NearestCity
    {
        $launch = $city->status === CityStatus::ComingSoon ? $city->expected_launch_on?->toDateString() : null;

        return new NearestCity($city->id, $city->name,
            $launch !== null && $launch >= OpeningCalendar::today() ? substr($launch, 0, 7) : null);
    }
}
