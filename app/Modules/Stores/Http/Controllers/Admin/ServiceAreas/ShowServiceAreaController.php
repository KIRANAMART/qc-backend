<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\ServiceAreas;

use App\Modules\Stores\Application\ServiceAreas\ShowServiceArea;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Http\Resources\ServiceAreaResource;

/**
 * @tags Service areas
 */
final class ShowServiceAreaController
{
    /**
     * Show the service area of a store.
     *
     * With the areas of the stores around it, for the map. Needs permission stores.area.view; 404 outside
     * your scope.
     */
    public function __invoke(DarkStore $store, ShowServiceArea $show): ServiceAreaResource
    {
        return new ServiceAreaResource($show($store));
    }
}
