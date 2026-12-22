<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\ServiceAreas;

use App\Modules\Stores\Application\ServiceAreas\SaveServiceArea;
use App\Modules\Stores\Application\ServiceAreas\ShowServiceArea;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Http\Requests\Admin\ServiceAreas\SaveServiceAreaRequest;
use App\Modules\Stores\Http\Resources\ServiceAreaResource;

/**
 * @tags Service areas
 */
final class SaveServiceAreaController
{
    /**
     * Save the service area of a store.
     *
     * Counts for new orders at once. The store must be inside, lines may not cross, every point is within
     * 10 km (400 on points). 409 SERVICE_AREA_OVERLAP when another store already serves a part of it, with
     * "overlaps" (store_id, code, name, area_km2); touching borders are fine. 409
     * SERVICE_AREA_VERSION_CONFLICT when someone else saved first. Needs permission stores.area.edit; 404
     * outside your scope.
     */
    public function __invoke(SaveServiceAreaRequest $request, DarkStore $store, SaveServiceArea $save, ShowServiceArea $show): ServiceAreaResource
    {
        $save($store, $request->radiusKm(), $request->points(), $request->version());

        return new ServiceAreaResource($show($store));
    }
}
