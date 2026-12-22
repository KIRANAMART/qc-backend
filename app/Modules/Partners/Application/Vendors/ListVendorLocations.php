<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Illuminate\Database\Eloquent\Collection;

/** GET /admin/v1/partners/vendors/{id}/locations: all of them, A to Z. No paging: a vendor has at most 20 (KAN-317). */
final class ListVendorLocations
{
    /** @return Collection<int, VendorLocation> */
    public function __invoke(Vendor $vendor): Collection
    {
        return $vendor->locations()->with('currentClosures')->orderByRaw('lower(name)')->orderBy('id')->get();
    }
}
