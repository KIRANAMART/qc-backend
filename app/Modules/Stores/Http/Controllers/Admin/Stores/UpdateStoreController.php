<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Stores;

use App\Modules\Stores\Application\Stores\DescribeStore;
use App\Modules\Stores\Application\Stores\UpdateStore;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Http\Requests\Admin\Stores\UpdateStoreRequest;
use App\Modules\Stores\Http\Resources\StoreResource;

/**
 * @tags Dark stores
 */
final class UpdateStoreController
{
    /**
     * Update a dark store.
     *
     * All fields of the edit form. City and code can't change; open and close have their own endpoints.
     * 409 STORE_VERSION_CONFLICT when someone else changed the store since you loaded it. Needs permission
     * stores.list.edit; 404 outside your scope.
     */
    public function __invoke(UpdateStoreRequest $request, DarkStore $store, UpdateStore $update, DescribeStore $describe): StoreResource
    {
        return new StoreResource($describe($update($store, $request->storeData(), $request->version())));
    }
}
