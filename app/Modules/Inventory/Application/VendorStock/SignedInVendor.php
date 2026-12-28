<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Partners\Contracts\VendorShop;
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

    /** For changes of the stock: our staff count what is in our dark stores. */
    public function shopThatCounts(): VendorShop
    {
        $shop = $this->shop();

        return $shop->usesOwnLocations ? $shop : throw VendorStockException::countedByUs();
    }

    public function actor(): VendorActor
    {
        return new VendorActor((string) $this->user->id(), (string) $this->user->name());
    }
}
