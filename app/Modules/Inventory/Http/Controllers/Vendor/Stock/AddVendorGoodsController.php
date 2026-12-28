<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\Stock;

use App\Modules\Inventory\Application\VendorStock\AddVendorGoods;
use App\Modules\Inventory\Http\Requests\Vendor\AddVendorGoodsRequest;
use App\Modules\Inventory\Http\Resources\Vendor\VendorGoodsResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags My stock
 */
final class AddVendorGoodsController
{
    /**
     * Add new goods.
     *
     * On top of the number of this moment. 409: LISTING_STOPPED, STOCK_COUNTED_BY_US, STOCK_TOO_LARGE above 99,999 pieces,
     * IDEMPOTENCY_KEY_REUSED. Needs permission inventory.manage.
     *
     * @status 201
     */
    public function __invoke(string $listing, AddVendorGoodsRequest $request, AddVendorGoods $add): JsonResponse
    {
        return (new VendorGoodsResource($add(strtolower($listing), (int) $request->validated('pieces'), $request->boolean('sell_again'), (string) $request->validated('idempotency_key'))))
            ->response()->setStatusCode(201);
    }
}
