<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Vendors;

use App\Modules\Partners\Application\Vendors\ListVendorPeople;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Http\Resources\VendorPersonResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Vendors
 */
final class ListVendorStaffController
{
    /**
     * List the staff of a vendor.
     *
     * Owner first, then active, invited and inactive people. Mobile numbers are always masked. Read only: the
     * owner manages them in the vendor portal. Needs permission partners.vendors.view; 404 outside your scope.
     */
    public function __invoke(Vendor $vendor, ListVendorPeople $list): AnonymousResourceCollection
    {
        return VendorPersonResource::collection($list($vendor));
    }
}
