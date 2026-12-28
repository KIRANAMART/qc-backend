<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\PurchaseOrders\LockOrder;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\GoodsReceiptLine;
use App\Modules\Inventory\Domain\Models\PurchaseOrderLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** POST /admin/v1/inventory/goods-receipts: a delivery of a purchase order is at the door. Whoever starts it again gets the open one. */
final class StartReceipt
{
    public function __construct(
        private readonly LockOrder $orders,
        private readonly StoresInScope $stores,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $orderId): GoodsReceipt
    {
        return DB::transaction(function () use ($orderId): GoodsReceipt {
            $order = $this->orders->one($orderId);
            $this->stores->one($order->store_id);
            if (! $order->status->isOnTheWay()) {
                throw PurchaseException::wrongStatus($order, PurchaseOrderStatus::PartlyReceived);
            }
            $open = GoodsReceipt::query()->where('order_id', $order->id)->where('status', ReceiptStatus::Counting)->first();
            if ($open !== null) {
                return $open;
            }
            $receipt = GoodsReceipt::query()->create([
                'order_id' => $order->id, 'supplier_id' => $order->supplier_id, 'store_id' => $order->store_id, 'city_id' => $order->city_id,
                'started_by_id' => $this->staff->id(), 'started_by_name' => $this->staff->name(),
            ])->refresh();
            $receipt->wasRecentlyCreated = true;
            $lines = $order->lines()->get()->filter(fn (PurchaseOrderLine $line): bool => $line->missing() > 0);
            GoodsReceiptLine::query()->insert(array_values($lines->map(fn (PurchaseOrderLine $line): array => [
                'id' => strtolower((string) Str::ulid()), 'receipt_id' => $receipt->id, 'order_line_id' => $line->id, 'position' => $line->position,
                'pack_size_id' => $line->pack_size_id, 'product_id' => $line->product_id, 'expected' => $line->missing(),
            ])->all()));
            $this->audit->record('inventory', 'receipt.started', 'goods_receipt', $receipt->id, after: ['number' => $receipt->displayNumber(), 'order' => $order->displayNumber()], cityId: $receipt->city_id, storeId: $receipt->store_id);

            return $receipt;
        });
    }
}
