<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Commission;

use App\Modules\Pricing\Application\Commission\ListVendorRates;
use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;
use App\Modules\Pricing\Http\Resources\Settings\VendorRateResource;

/**
 * @tags Commission
 */
final class ShowVendorRateController
{
    /**
     * Show the commission of a vendor.
     *
     * Its own rate or the default. Needs permission finance.commission.view and the "All cities" scope.
     */
    public function __invoke(string $vendor_id, AllCitiesRequest $request, ListVendorRates $list): VendorRateResource
    {
        return new VendorRateResource($list->one(strtolower($vendor_id)));
    }
}
