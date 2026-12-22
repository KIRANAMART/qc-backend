<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Vendors;

use App\Modules\Partners\Application\Vendors\ListVendors;
use App\Modules\Partners\Http\Requests\Admin\Vendors\ListVendorsRequest;
use App\Modules\Partners\Http\Resources\VendorListItemResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Vendors
 */
final class ListVendorsController
{
    /**
     * List vendors.
     *
     * Only cities inside your scope, A to Z by shop name; 20 per page (max 100). Needs permission
     * partners.vendors.view.
     */
    public function __invoke(ListVendorsRequest $request, ListVendors $list): AnonymousResourceCollection
    {
        return VendorListItemResource::collection($list($request->filters()));
    }
}
