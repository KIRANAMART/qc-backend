<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Partners\Contracts\VendorShop;

/** The shop that sent a request, and whether it may sell what staff want to link it to. */
final class VendorOfRequest
{
    public function __construct(
        private readonly FindsVendorShops $shops,
        private readonly LoadCategoryTree $tree,
    ) {}

    public function shop(VendorProductRequest $request): VendorShop
    {
        // Vendors are never deleted.
        return $this->shops->byIds([$request->vendor_id])[$request->vendor_id]
            ?? throw new \LogicException("Vendor {$request->vendor_id} of a product request does not exist.");
    }

    /** Staff may pick another category than the vendor did, but not one of a product group it has no licence for. */
    public function mustBeAllowed(VendorShop $shop, string $categoryId): void
    {
        $tree = ($this->tree)();
        $category = $tree->find($categoryId);
        if ($category !== null && ! $shop->maySell($tree->groupOf($category))) {
            throw ProductRequestException::vendorMayNotSell($shop->name, $tree->path($category)[0]->name);
        }
    }
}
