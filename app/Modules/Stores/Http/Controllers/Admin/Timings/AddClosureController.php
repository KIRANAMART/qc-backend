<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Timings;

use App\Modules\Stores\Application\Timings\AddClosure;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Http\Requests\Admin\Timings\AddClosureRequest;
use App\Modules\Stores\Http\Resources\StoreClosureResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Store timings
 */
final class AddClosureController
{
    /**
     * Add a holiday closure.
     *
     * Whole Indian days. A closure that starts today stops new orders at once. 400 on starts_on when the days
     * overlap another closure, 409 CLOSURE_LIMIT_REACHED at 50 planned ones. Needs permission
     * stores.timings.edit; 404 outside your scope.
     */
    public function __invoke(AddClosureRequest $request, DarkStore $store, AddClosure $add): JsonResponse
    {
        return (new StoreClosureResource($add($store, $request->closureData())))->response()->setStatusCode(201);
    }
}
