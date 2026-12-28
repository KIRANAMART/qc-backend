<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;

/** A receipt that is still being counted, locked until the transaction ends. */
final class LockReceipt
{
    public function counting(string $id): GoodsReceipt
    {
        $receipt = GoodsReceipt::query()->lockForUpdate()->findOrFail($id);
        if ($receipt->status !== ReceiptStatus::Counting) {
            throw PurchaseException::receiptEnded($receipt);
        }

        return $receipt;
    }
}
