<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Receipts;

use App\Modules\Inventory\Application\Receipts\ShowReceipt;
use App\Modules\Inventory\Application\Receipts\StartReceipt;
use App\Modules\Inventory\Http\Requests\Admin\Receipts\StartReceiptRequest;
use App\Modules\Inventory\Http\Resources\GoodsReceiptDetailResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Goods receipts
 */
final class StartReceiptController
{
    /**
     * Start to count a delivery.
     *
     * Of a purchase order that was sent. When somebody counts it already, the answer is that receipt with 200. 409
     * PURCHASE_ORDER_WRONG_STATUS when it is cancelled, closed or a draft. Needs permission inventory.inward.create.
     */
    public function __invoke(StartReceiptRequest $request, StartReceipt $start, ShowReceipt $show): GoodsReceiptDetailResource|JsonResponse
    {
        $receipt = $start($request->orderId());

        if (! $receipt->wasRecentlyCreated) {
            return new GoodsReceiptDetailResource($show($receipt));
        }

        return (new GoodsReceiptDetailResource($show($receipt)))->response()->setStatusCode(201);
    }
}
