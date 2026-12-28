<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Receipts;

use App\Modules\Inventory\Application\Receipts\ShowReceipt;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Http\Resources\GoodsReceiptDetailResource;

/**
 * @tags Goods receipts
 */
final class ShowReceiptController
{
    /**
     * Show a goods receipt.
     *
     * With all products. Also by number: goods-receipts/GR-000037. Needs permission inventory.inward.view.
     */
    public function __invoke(GoodsReceipt $goods_receipt, ShowReceipt $show): GoodsReceiptDetailResource
    {
        return new GoodsReceiptDetailResource($show($goods_receipt));
    }
}
