<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Identity\Contracts\FindsVendorPeople;
use App\Modules\Identity\Contracts\VendorPerson;
use App\Modules\Partners\Domain\Models\Vendor;

/** GET /admin/v1/partners/vendors/{id}/staff. */
final class ListVendorPeople
{
    public function __construct(private readonly FindsVendorPeople $people) {}

    /** @return list<VendorPerson> */
    public function __invoke(Vendor $vendor): array
    {
        return $this->people->ofVendor($vendor->id);
    }
}
