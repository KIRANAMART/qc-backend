<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Receipts;

use App\Modules\Inventory\Application\Receipts\FinishReceipt;
use App\Modules\Inventory\Application\Receipts\ShowReceipt;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Http\Requests\Admin\Receipts\FinishReceiptRequest;
use App\Modules\Inventory\Http\Resources\GoodsReceiptDetailResource;

/**
 * @tags Goods receipts
 */
final class FinishReceiptController
{
    /**
     * Finish a goods receipt.
     *
     * Now the goods are in stock, each batch with its own line in the ledger, and the buying cost and the order change too. It
     * can't be undone. 409: RECEIPT_NOT_COMPLETE with line_ids, RECEIPT_NEEDS_INVOICE, RECEIPT_IS_EMPTY, RECEIPT_REST_OPEN with
     * missing_pieces (send rest_comes_later), RECEIPT_DATES_TOO_CLOSE with line_ids, RECEIPT_NOT_COUNTING. Needs permission
     * inventory.inward.create.
     */
    public function __invoke(GoodsReceipt $goods_receipt, FinishReceiptRequest $request, FinishReceipt $finish, ShowReceipt $show): GoodsReceiptDetailResource
    {
        return new GoodsReceiptDetailResource($show($finish($goods_receipt, $request->restComesLater())));
    }
}
