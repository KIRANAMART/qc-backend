<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\Stock;

use App\Modules\Inventory\Application\VendorStock\UndoVendorGoods;
use App\Modules\Inventory\Http\Resources\Vendor\VendorGoodsResource;

/**
 * @tags My stock
 */
final class UndoVendorGoodsController
{
    /**
     * Take new goods back.
     *
     * Within 15 minutes. A second line in the history takes the pieces out, and the sold out mark comes back when it was there. 409:
     * GOODS_IN_ORDERS when customers bought some already, GOODS_UNDO_TOO_LATE when it is too long ago or somebody typed a number
     * since. Needs permission inventory.manage.
     */
    public function __invoke(string $addition, UndoVendorGoods $undo): VendorGoodsResource
    {
        return new VendorGoodsResource($undo(strtolower($addition)));
    }
}
