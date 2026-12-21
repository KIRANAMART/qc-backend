<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Stores;

use App\Modules\Stores\Application\Stores\DescribeStore;
use App\Modules\Stores\Application\Stores\OpenStore;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Http\Resources\StoreResource;

/**
 * @tags Dark stores
 */
final class OpenStoreController
{
    /**
     * Open a dark store.
     *
     * 409 STORE_NOT_READY without a service area and timings, STORE_ALREADY_OPEN when someone opened it
     * first. Needs permission stores.timings.edit; 404 outside your scope.
     */
    public function __invoke(DarkStore $store, OpenStore $open, DescribeStore $describe): StoreResource
    {
        return new StoreResource($describe($open($store)));
    }
}
