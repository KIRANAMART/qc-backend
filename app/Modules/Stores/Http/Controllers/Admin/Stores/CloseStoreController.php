<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Stores;

use App\Modules\Stores\Application\Stores\CloseStore;
use App\Modules\Stores\Application\Stores\DescribeStore;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Http\Requests\Admin\Stores\CloseStoreRequest;
use App\Modules\Stores\Http\Resources\StoreResource;

/**
 * @tags Dark stores
 */
final class CloseStoreController
{
    /**
     * Close a dark store.
     *
     * New orders stop, running orders finish; it opens again only by hand. 409 STORE_ALREADY_CLOSED when
     * someone closed it first, STORE_NOT_OPEN when it was never opened. Needs permission
     * stores.timings.edit; 404 outside your scope.
     */
    public function __invoke(CloseStoreRequest $request, DarkStore $store, CloseStore $close, DescribeStore $describe): StoreResource
    {
        return new StoreResource($describe($close($store, $request->reason(), $request->note())));
    }
}
