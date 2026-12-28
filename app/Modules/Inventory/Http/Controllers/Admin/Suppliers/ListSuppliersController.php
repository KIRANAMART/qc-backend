<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Suppliers;

use App\Modules\Inventory\Application\Suppliers\ListSuppliers;
use App\Modules\Inventory\Http\Requests\Admin\Suppliers\ListSuppliersRequest;
use App\Modules\Inventory\Http\Resources\SupplierResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Suppliers
 */
final class ListSuppliersController
{
    /**
     * List suppliers.
     *
     * A to Z, 20 per page (max 100). meta.counts: all, active, switched_off. Staff of single stores see those that deliver to the
     * city of their stores. Needs permission inventory.suppliers.view.
     */
    public function __invoke(ListSuppliersRequest $request, ListSuppliers $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());

        return SupplierResource::collection($page->rows->withPath($request->url())->withQueryString())->additional(['meta' => ['counts' => $page->counts]]);
    }
}
