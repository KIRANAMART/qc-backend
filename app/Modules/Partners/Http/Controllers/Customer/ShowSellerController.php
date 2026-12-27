<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Customer;

use App\Modules\Partners\Application\Vendors\ShowSeller;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Http\Resources\SellerResource;

/**
 * @tags Sellers
 */
final class ShowSellerController
{
    /**
     * Show who a seller is.
     *
     * Business name, address, contact and licences of a vendor, for "About this seller" on the product page. By the
     * vendor_id of an offer. 404 for a suspended vendor. No login needed.
     *
     * @unauthenticated
     */
    public function __invoke(Vendor $vendor, ShowSeller $show): SellerResource
    {
        return new SellerResource($show($vendor));
    }
}
