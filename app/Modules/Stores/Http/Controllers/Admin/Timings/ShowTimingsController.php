<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Timings;

use App\Modules\Stores\Application\Timings\ShowTimings;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Http\Resources\TimingsResource;

/**
 * @tags Store timings
 */
final class ShowTimingsController
{
    /**
     * Show the timings of a store.
     *
     * Opening hours, running and planned closures, and what they mean right now. Needs permission
     * stores.timings.view; 404 outside your scope.
     */
    public function __invoke(DarkStore $store, ShowTimings $show): TimingsResource
    {
        return new TimingsResource($show($store));
    }
}
