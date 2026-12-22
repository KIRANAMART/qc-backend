<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Timings;

use App\Modules\Stores\Application\Timings\SaveOpeningHours;
use App\Modules\Stores\Application\Timings\ShowTimings;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Http\Requests\Admin\Timings\SaveOpeningHoursRequest;
use App\Modules\Stores\Http\Resources\TimingsResource;

/**
 * @tags Store timings
 */
final class SaveOpeningHoursController
{
    /**
     * Save the opening hours of a store.
     *
     * All seven days together, one period per day, Indian time. They count at once; the open / close switch
     * does not change. 409 TIMINGS_VERSION_CONFLICT when someone else saved first. Needs permission
     * stores.timings.edit; 404 outside your scope.
     */
    public function __invoke(SaveOpeningHoursRequest $request, DarkStore $store, SaveOpeningHours $save, ShowTimings $show): TimingsResource
    {
        $save($store, $request->week(), $request->version());

        return new TimingsResource($show($store));
    }
}
