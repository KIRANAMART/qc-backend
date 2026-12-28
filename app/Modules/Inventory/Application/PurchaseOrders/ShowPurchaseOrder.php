<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrderLine;

/** GET /admin/v1/inventory/purchase-orders/{purchase_order}, and the answer of everything that changes one. */
final class ShowPurchaseOrder
{
    public function __construct(
        private readonly DescribeOrders $describe,
        private readonly FindsPackSizes $packSizes,
        private readonly FindLastPrices $lastPrices,
        private readonly CurrentStaffMember $staff,
    ) {}

    public function __invoke(PurchaseOrder $order): OrderDetail
    {
        $view = $this->describe->one($order);
        $lines = array_values($order->lines()->get()->all());
        $ids = array_map(fn (PurchaseOrderLine $line): string => $line->pack_size_id, $lines);
        [$packSizes, $pictures, $prices] = [$this->packSizes->byIds($ids), $this->packSizes->pictures($ids), ($this->lastPrices)($ids, $order->supplier_id, $order)];
        $smallest = $order->supplier->min_order_paise;

        return new OrderDetail(
            $view,
            array_map(fn (PurchaseOrderLine $line): OrderLineView => new OrderLineView($line, $packSizes[$line->pack_size_id] ?? null, $pictures[$line->pack_size_id] ?? null, $prices[$line->pack_size_id] ?? null), $lines),
            array_values($order->events()->get()->all()),
            array_values(GoodsReceipt::query()->where('order_id', $order->id)->where('status', '<>', ReceiptStatus::ThrownAway)->orderBy('number')->get()->all()),
            $smallest !== null && $order->goods_paise < $smallest,
            ! $order->needsApproval() || $this->staff->can('inventory.purchase-orders.approve'),
        );
    }
}
