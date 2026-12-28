<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Receipts;

use App\Modules\Inventory\Application\Receipts\DescribeReceipts;
use App\Modules\Inventory\Application\Receipts\ThrowAwayReceipt;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Http\Resources\GoodsReceiptResource;

/**
 * @tags Goods receipts
 */
final class ThrowAwayReceiptController
{
    /**
     * Throw a goods receipt away.
     *
     * Started by mistake, or the whole delivery went back. The order can be counted again. 409 RECEIPT_NOT_COUNTING. Needs
     * permission inventory.inward.create.
     */
    public function __invoke(GoodsReceipt $goods_receipt, ThrowAwayReceipt $throwAway, DescribeReceipts $describe): GoodsReceiptResource
    {
        return new GoodsReceiptResource($describe->many([$throwAway($goods_receipt->id)])[0]);
    }
}
