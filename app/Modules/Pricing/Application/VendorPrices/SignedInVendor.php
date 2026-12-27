<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Partners\Contracts\VendorShop;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** The shop of the signed-in vendor user. It always comes from the session, never from an id in the request. */
final class SignedInVendor
{
    public function __construct(
        private readonly CurrentVendorUser $user,
        private readonly FindsVendorShops $shops,
    ) {}

    /** 404 for a login without a vendor. */
    public function shop(): VendorShop
    {
        $id = (string) $this->user->vendorId();

        return $this->shops->byIds([$id])[$id] ?? throw new ModelNotFoundException;
    }

    public function author(): Author
    {
        return new Author(PriceSource::Vendor, $this->user->id(), $this->user->name());
    }
}
