<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Timings;

use App\Modules\Stores\Application\Timings\RemoveClosure;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreClosure;
use Illuminate\Http\Response;

/**
 * @tags Store timings
 */
final class RemoveClosureController
{
    /**
     * Remove a holiday closure.
     *
     * The store takes orders on those days again, in its normal hours; a running closure ends now. 409
     * CLOSURE_IS_OVER when it is past. Needs permission stores.timings.edit; 404 outside your scope.
     */
    public function __invoke(DarkStore $store, StoreClosure $closure, RemoveClosure $remove): Response
    {
        $remove($store, $closure);

        return response()->noContent();
    }
}
