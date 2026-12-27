<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Serviceability;

use App\Modules\Stores\Contracts\Serviceability\FindsShopPlace;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use App\Modules\Stores\Contracts\Serviceability\ShopPlace;
use App\Modules\Stores\Contracts\Serviceability\ShopPlaceKind;
use App\Modules\Stores\Domain\Enums\CityStatus;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Geo\GeoPoint;
use App\Support\Geo\PostgisPoint;
use Illuminate\Database\Eloquent\Builder;

final class FindShopPlace implements FindsShopPlace
{
    /** @param  string  $mainStoreCode  config stores.main_store; '' = the first open store */
    public function __construct(
        private readonly CheckServiceability $check,
        private readonly string $mainStoreCode,
    ) {}

    public function for(?GeoPoint $visitor): ShopPlace
    {
        if ($visitor === null) {
            return $this->mainStore();
        }

        $here = $this->check->at($visitor->latitude, $visitor->longitude);
        if ($here->store !== null || $here->vendorLocations !== []) {
            return new ShopPlace(ShopPlaceKind::Delivers, $here);
        }

        $nearest = $here->city === null ? null : $this->stores()
            ->where('city_id', $here->city->id)
            ->orderByRaw('(status = ?) desc, ST_Distance(location, ?::geography)', [StoreStatus::Open->value, PostgisPoint::encode($visitor)])
            ->first();

        return $nearest === null ? $this->mainStore() : new ShopPlace(ShopPlaceKind::NearestStore, $this->check->atStore($nearest));
    }

    private function mainStore(): ShopPlace
    {
        $chosen = $this->mainStoreCode === '' ? null : $this->stores()->where('code', $this->mainStoreCode)->first();
        // Ids are in the order the stores were made.
        $store = $chosen ?? $this->stores()->orderByRaw('(status = ?) desc, id', [StoreStatus::Open->value])->first();

        return new ShopPlace(ShopPlaceKind::MainStore, $store === null ? Serviceability::outside(null) : $this->check->atStore($store));
    }

    /**
     * Stores customers may know: they were open at least once, in a live city.
     *
     * @return Builder<DarkStore>
     */
    private function stores(): Builder
    {
        return DarkStore::query()
            ->with(['city', 'timings'])
            ->where('status', '<>', StoreStatus::Setup)
            ->whereHas('city', fn (Builder $city) => $city->where('status', CityStatus::Live));
    }
}
