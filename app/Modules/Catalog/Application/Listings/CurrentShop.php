<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** The shop of the signed-in vendor user. It always comes from the session, never from an id in the request. */
final class CurrentShop
{
    public function __construct(
        private readonly CurrentVendorUser $user,
        private readonly FindsVendorShops $shops,
    ) {}

    /** 404 for a test login that was made without a vendor (identity:create-vendor-owner). */
    public function get(): VendorShop
    {
        $id = (string) $this->user->vendorId();

        return $this->shops->byIds([$id])[$id] ?? throw new ModelNotFoundException;
    }
}
