<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Commission;

use App\Modules\Pricing\Application\Commission\ListVendorRates;
use App\Modules\Pricing\Application\Commission\RemoveVendorRate;
use App\Modules\Pricing\Http\Requests\Admin\Commission\RemoveRateRequest;
use App\Modules\Pricing\Http\Resources\Settings\VendorRateResource;

/**
 * @tags Commission
 */
final class RemoveVendorRateController
{
    /**
     * Take a vendor back to the default rate.
     *
     * For orders placed from now on. The owner gets an SMS and an email. 409 SETTING_VERSION_CONFLICT. Needs permission
     * finance.commission.edit and the "All cities" scope.
     */
    public function __invoke(string $vendor_id, RemoveRateRequest $request, RemoveVendorRate $remove, ListVendorRates $list): VendorRateResource
    {
        $vendorId = strtolower($vendor_id);
        $remove($vendorId, $request->version(), $request->note());

        return new VendorRateResource($list->one($vendorId));
    }
}
