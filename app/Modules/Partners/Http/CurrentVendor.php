<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http;

use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Domain\Models\Vendor;

/** The vendor of the signed-in vendor user. It always comes from the session, never from an id in the request. */
final class CurrentVendor
{
    public function __construct(private readonly CurrentVendorUser $user) {}

    /** 404 for a test login that was made without a vendor (identity:create-vendor-owner). */
    public function get(): Vendor
    {
        return Vendor::query()->findOrFail($this->user->vendorId());
    }
}
