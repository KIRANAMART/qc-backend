<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Receipts;

use App\Modules\Inventory\Application\Receipts\CountGoods;
use App\Modules\Inventory\Application\Receipts\ShowReceipt;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Http\Requests\Admin\Receipts\CountGoodsRequest;
use App\Modules\Inventory\Http\Resources\GoodsReceiptLineResource;

/**
 * @tags Goods receipts
 */
final class CountGoodsController
{
    /**
     * Count one product of a delivery.
     *
     * Saved by itself, so nothing is lost when the phone has no network; sending it again changes nothing. Nothing is in stock yet.
     * 400 when goods are past their last day to sell: they have to be refused. 409 RECEIPT_NOT_COUNTING. Needs permission
     * inventory.inward.create.
     */
    public function __invoke(GoodsReceipt $goods_receipt, string $receipt_line, CountGoodsRequest $request, CountGoods $count, ShowReceipt $show): GoodsReceiptLineResource
    {
        return new GoodsReceiptLineResource($show->lines([$count($goods_receipt, strtolower($receipt_line), $request->goods())])[0]);
    }
}
