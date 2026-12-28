<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Shared;

use App\Http\Api\ProblemException;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\Supplier;

/** Business rule errors of suppliers, purchase orders and goods receipts (docs/purchasing.md). */
final class PurchaseException extends ProblemException
{
    public static function supplierExists(Supplier $supplier): self
    {
        return new self(409, 'SUPPLIER_EXISTS', "{$supplier->displayNumber()}, {$supplier->name}, has this GSTIN already.", extensions: [
            'supplier' => ['id' => $supplier->id, 'number' => $supplier->displayNumber(), 'name' => $supplier->name, 'active' => $supplier->active],
        ]);
    }

    public static function supplierChangedByOthers(Supplier $supplier): self
    {
        return new self(409, 'SUPPLIER_VERSION_CONFLICT', ($supplier->updated_by_name ?? 'Someone else').' changed this supplier a moment ago. Nothing was saved. Load it again.', extensions: ['changed_by' => $supplier->updated_by_name]);
    }

    public static function supplierHasOrders(): self
    {
        return new self(409, 'SUPPLIER_HAS_ORDERS', 'There are purchase orders of this supplier, so it stays. Switch it off instead.');
    }

    public static function needsCityScope(): self
    {
        return new self(403, 'SUPPLIER_NEEDS_CITY_SCOPE', 'Suppliers are kept by staff of the whole city or of all cities.');
    }

    public static function orderChangedByOthers(PurchaseOrder $order): self
    {
        return new self(409, 'PURCHASE_ORDER_VERSION_CONFLICT', "{$order->displayNumber()} was changed a moment ago. Nothing was saved. Load it again.", extensions: ['status' => $order->status->value]);
    }

    public static function notDraft(PurchaseOrder $order): self
    {
        return new self(409, 'PURCHASE_ORDER_NOT_DRAFT', "{$order->displayNumber()} is not a draft any more. Cancel it and make a copy to change it.", extensions: ['status' => $order->status->value]);
    }

    public static function wrongStatus(PurchaseOrder $order, PurchaseOrderStatus $wanted): self
    {
        return new self(409, 'PURCHASE_ORDER_WRONG_STATUS', match ($wanted) {
            PurchaseOrderStatus::Cancelled => 'Only an order of which nothing came can be cancelled.',
            PurchaseOrderStatus::Closed => 'Only an order of which a part came can be closed.',
            default => 'This order does not wait for goods.',
        }, extensions: ['status' => $order->status->value]);
    }

    /** @param  array<string, string>  $problems  field => what is wrong */
    public static function notReady(array $problems): self
    {
        return new self(409, 'PURCHASE_ORDER_NOT_READY', array_values($problems)[0], extensions: [
            'problems' => array_map(fn (string $field, string $message): array => ['field' => $field, 'message' => $message], array_keys($problems), $problems),
        ]);
    }

    public static function needsApproval(): self
    {
        return new self(403, 'PURCHASE_ORDER_NEEDS_APPROVAL', 'This order is so large that somebody else has to approve it. Ask for the approval.', extensions: [
            'approval_above_paise' => (int) config('inventory.purchase_orders.approval_above_paise'),
        ]);
    }

    public static function noApprovalNeeded(): self
    {
        return new self(409, 'PURCHASE_ORDER_NEEDS_NO_APPROVAL', 'You can send this order yourself.');
    }

    public static function notWaiting(PurchaseOrder $order): self
    {
        return new self(409, 'PURCHASE_ORDER_NOT_WAITING', 'This order does not wait for an approval any more.', extensions: ['status' => $order->status->value]);
    }

    public static function emailFailed(string $address): self
    {
        return new self(502, 'PURCHASE_ORDER_EMAIL_FAILED', "The email to {$address} could not be sent. The order is still a draft. Try again, or send it in another way.");
    }

    public static function beingCounted(GoodsReceipt $receipt): self
    {
        return new self(409, 'PURCHASE_ORDER_BEING_COUNTED', "{$receipt->started_by_name} is counting goods of this order in {$receipt->displayNumber()}. Finish that first or throw it away.", extensions: [
            'receipt' => ['id' => $receipt->id, 'number' => $receipt->displayNumber()],
        ]);
    }

    public static function keyReused(): self
    {
        return new self(409, 'IDEMPOTENCY_KEY_REUSED', 'This key belongs to another purchase order. Use a new one.');
    }

    public static function receiptEnded(GoodsReceipt $receipt): self
    {
        return new self(409, 'RECEIPT_NOT_COUNTING', "{$receipt->displayNumber()} is not being counted any more.", extensions: ['status' => $receipt->status->value, 'ended_by' => $receipt->ended_by_name]);
    }

    public static function invoiceExists(GoodsReceipt $receipt): self
    {
        return new self(409, 'INVOICE_EXISTS', "This invoice of the supplier came in with {$receipt->displayNumber()} already.", extensions: ['receipt' => ['id' => $receipt->id, 'number' => $receipt->displayNumber()]]);
    }

    /** @param  list<string>  $lineIds */
    public static function notAllCounted(array $lineIds): self
    {
        return new self(409, 'RECEIPT_NOT_COMPLETE', (count($lineIds) === 1 ? '1 product is' : count($lineIds).' products are').' not counted yet. Type 0 for what did not come.', extensions: ['line_ids' => $lineIds]);
    }

    public static function invoiceMissing(): self
    {
        return new self(409, 'RECEIPT_NEEDS_INVOICE', 'Type in the number and date of the invoice first.');
    }

    public static function nothingCame(): self
    {
        return new self(409, 'RECEIPT_IS_EMPTY', 'Nothing was taken in. Throw this receipt away instead.');
    }

    public static function askAboutRest(int $missing): self
    {
        return new self(409, 'RECEIPT_REST_OPEN', "{$missing} ordered pieces did not come. Say whether they come later.", extensions: ['missing_pieces' => $missing]);
    }

    /** @param  list<string>  $lineIds */
    public static function tooLateToSell(array $lineIds): self
    {
        return new self(409, 'RECEIPT_DATES_TOO_CLOSE', 'Some pieces are past their last day to sell now. Count these products again.', extensions: ['line_ids' => $lineIds]);
    }
}
