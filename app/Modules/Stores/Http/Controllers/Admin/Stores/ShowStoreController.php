<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Stores;

use App\Modules\Stores\Application\Stores\DescribeStore;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Http\Resources\StoreResource;

/**
 * @tags Dark stores
 */
final class ShowStoreController
{
    /**
     * Show a dark store.
     *
     * Phone and email are masked for staff who can neither edit nor open and close it. 404 when the store
     * is outside your scope. Needs permission stores.list.view.
     */
    public function __invoke(DarkStore $store, DescribeStore $describe): StoreResource
    {
        return new StoreResource($describe($store));
    }
}
