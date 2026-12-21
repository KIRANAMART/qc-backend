<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Stores;

use App\Modules\Stores\Application\Stores\CreateStore;
use App\Modules\Stores\Application\Stores\DescribeStore;
use App\Modules\Stores\Http\Requests\Admin\Stores\CreateStoreRequest;
use App\Modules\Stores\Http\Resources\StoreResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Dark stores
 */
final class CreateStoreController
{
    /**
     * Create a dark store.
     *
     * It gets the next code of its city (BLR-07) and starts in setup. A city head can add stores in their
     * own city; staff limited to single stores get 403. Needs permission stores.list.create.
     *
     * @status 201
     */
    public function __invoke(CreateStoreRequest $request, CreateStore $create, DescribeStore $describe): JsonResponse
    {
        return (new StoreResource($describe($create($request->cityId(), $request->storeData()))))
            ->response()
            ->setStatusCode(201);
    }
}
