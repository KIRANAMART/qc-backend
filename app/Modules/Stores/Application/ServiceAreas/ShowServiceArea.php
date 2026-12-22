<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\ServiceAreas;

use App\Modules\Stores\Domain\Casts\PostgisPoint;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\ServiceArea;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/stores/{id}/service-area: the saved area and the ones around it, which it may not overlap. */
final class ShowServiceArea
{
    public function __invoke(DarkStore $store): ServiceAreaView
    {
        $area = ServiceArea::query()->select('*')
            ->selectRaw('ST_Area(boundary::geography) / 1000000 as area_km2')
            ->find($store->id);

        return new ServiceAreaView(
            store: $store,
            area: $area,
            areaKm2: $area === null ? null : round((float) $area->getAttribute('area_km2'), 2),
            neighbours: $this->neighbours($store),
        );
    }

    /**
     * Every other area in the city, and those of another city that this store could reach.
     *
     * @return list<ServiceArea>
     */
    private function neighbours(DarkStore $store): array
    {
        return array_values(ServiceArea::query()
            ->with('store')
            ->whereKeyNot($store->id)
            ->where(fn (Builder $query) => $query
                ->whereHas('store', fn (Builder $other) => $other->where('city_id', $store->city_id))
                ->orWhereRaw('ST_DWithin(boundary::geography, ?::geography, ?)',
                    [PostgisPoint::encode($store->location), ServiceAreaRules::MAX_KM * 1000]))
            ->orderBy('store_id')
            ->get()
            ->all());
    }
}
