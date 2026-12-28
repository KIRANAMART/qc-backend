<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;

/** A purchase order for a change, locked until the transaction ends. Always before its goods receipt. */
final class LockOrder
{
    public function one(string $id): PurchaseOrder
    {
        return PurchaseOrder::query()->lockForUpdate()->findOrFail($id);
    }

    /** A draft as the staff member saw it. */
    public function draft(string $id, int $version): PurchaseOrder
    {
        $order = $this->one($id);
        if ($order->status !== PurchaseOrderStatus::Draft) {
            throw PurchaseException::notDraft($order);
        }
        if ($order->version !== $version) {
            throw PurchaseException::orderChangedByOthers($order);
        }

        return $order;
    }
}
