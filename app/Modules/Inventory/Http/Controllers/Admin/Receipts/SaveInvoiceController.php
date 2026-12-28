<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Receipts;

use App\Modules\Inventory\Application\Receipts\DescribeReceipts;
use App\Modules\Inventory\Application\Receipts\SaveInvoice;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Http\Requests\Admin\Receipts\SaveInvoiceRequest;
use App\Modules\Inventory\Http\Resources\GoodsReceiptResource;

/**
 * @tags Goods receipts
 */
final class SaveInvoiceController
{
    /**
     * Save the invoice of a delivery.
     *
     * Needed before the receipt can be finished. 409: INVOICE_EXISTS with the receipt that has it, RECEIPT_NOT_COUNTING. Needs
     * permission inventory.inward.create.
     */
    public function __invoke(GoodsReceipt $goods_receipt, SaveInvoiceRequest $request, SaveInvoice $save, DescribeReceipts $describe): GoodsReceiptResource
    {
        return new GoodsReceiptResource($describe->many([$save($goods_receipt->id, $request->number(), $request->invoiceDate(), $request->totalPaise())])[0]);
    }
}
