<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Domain\Enums\VendorStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** GET /customer/v1/partners/sellers/{vendor}. A suspended vendor sells nothing, so customers don't find it. */
final class ShowSeller
{
    public function __invoke(Vendor $vendor): Vendor
    {
        return $vendor->status === VendorStatus::Active ? $vendor : throw (new ModelNotFoundException)->setModel(Vendor::class, [$vendor->id]);
    }
}
