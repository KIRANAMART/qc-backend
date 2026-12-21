<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Stores;

use App\Modules\Stores\Application\Stores\ListStores;
use App\Modules\Stores\Http\Requests\Admin\Stores\ListStoresRequest;
use App\Modules\Stores\Http\Resources\StoreListItemResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Dark stores
 */
final class ListStoresController
{
    /**
     * List dark stores.
     *
     * Search by name, code or pincode; filter by city, type and status; sort by name (default), city or
     * status; 20 per page (max 100). Only stores inside your scope: all, your cities or your own stores.
     * meta.status_counts counts every matching store, not only this page. Needs permission stores.list.view.
     */
    public function __invoke(ListStoresRequest $request, ListStores $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());

        return StoreListItemResource::collection($page->stores)
            ->additional(['meta' => ['status_counts' => $page->statusCounts]]);
    }
}
