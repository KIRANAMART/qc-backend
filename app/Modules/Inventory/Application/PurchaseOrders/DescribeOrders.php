<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrderLine;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;
use Illuminate\Database\Eloquent\Collection;

final class DescribeOrders
{
    public function __construct(private readonly FindsDarkStores $stores) {}

    /**
     * @param  list<PurchaseOrder>  $orders
     * @return list<OrderView>
     */
    public function many(array $orders): array
    {
        (new Collection($orders))->loadMissing('supplier');
        $sums = PurchaseOrderLine::query()->toBase()->whereIn('order_id', array_map(fn (PurchaseOrder $order): string => $order->id, $orders))
            ->groupBy('order_id')->selectRaw('order_id, count(*) AS products, sum(pieces) AS pieces, sum(received_pieces) AS received')->get()->keyBy('order_id');
        $stores = $this->stores->all();

        return array_map(fn (PurchaseOrder $order): OrderView => new OrderView($order, $stores[$order->store_id],
            (int) ($sums[$order->id]->products ?? 0), (int) ($sums[$order->id]->pieces ?? 0), (int) ($sums[$order->id]->received ?? 0)), $orders);
    }

    public function one(PurchaseOrder $order): OrderView
    {
        return $this->many([$order])[0];
    }
}
