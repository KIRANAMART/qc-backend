<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Commission;

use App\Modules\Pricing\Application\Commission\ListVendorRates;
use App\Modules\Pricing\Application\Commission\SetVendorRate;
use App\Modules\Pricing\Http\Requests\Admin\Commission\SaveRateRequest;
use App\Modules\Pricing\Http\Resources\Settings\VendorRateResource;

/**
 * @tags Commission
 */
final class SaveVendorRateController
{
    /**
     * Give a vendor its own rate, or change it.
     *
     * Version 0 adds one. It stays when the default changes. Counts for orders placed from now on. The owner gets an SMS and an email. 409
     * COMMISSION_RATE_EXISTS or SETTING_VERSION_CONFLICT. Needs permission finance.commission.edit and the "All cities" scope.
     */
    public function __invoke(string $vendor_id, SaveRateRequest $request, SetVendorRate $set, ListVendorRates $list): VendorRateResource
    {
        $vendorId = strtolower($vendor_id);
        $set($vendorId, $request->bps(), $request->version(), $request->note());

        return new VendorRateResource($list->one($vendorId));
    }
}
