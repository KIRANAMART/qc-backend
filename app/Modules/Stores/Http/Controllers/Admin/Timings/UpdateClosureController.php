<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Timings;

use App\Modules\Stores\Application\Timings\UpdateClosure;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreClosure;
use App\Modules\Stores\Http\Requests\Admin\Timings\UpdateClosureRequest;
use App\Modules\Stores\Http\Resources\StoreClosureResource;

/**
 * @tags Store timings
 */
final class UpdateClosureController
{
    /**
     * Change a holiday closure.
     *
     * A running closure keeps its first day; an earlier last day (today or later) ends it sooner. 409
     * CLOSURE_VERSION_CONFLICT when someone else changed it, CLOSURE_IS_OVER when it is past. Needs
     * permission stores.timings.edit; 404 outside your scope.
     */
    public function __invoke(UpdateClosureRequest $request, DarkStore $store, StoreClosure $closure, UpdateClosure $update): StoreClosureResource
    {
        return new StoreClosureResource($update($store, $closure, $request->closureData(), $request->version()));
    }
}
