<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Application\LowStock\FindsPiecesOnOrder;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use Illuminate\Support\Facades\DB;

/** What suppliers still have to bring. */
final class FindPiecesOnOrder implements FindsPiecesOnOrder
{
    public function of(array $storeIds): array
    {
        $rows = DB::table('inventory.purchase_order_lines as l')->join('inventory.purchase_orders as o', 'o.id', '=', 'l.order_id')
            ->whereIn('o.store_id', $storeIds)->whereIn('o.status', [PurchaseOrderStatus::Sent->value, PurchaseOrderStatus::PartlyReceived->value])
            ->whereColumn('l.received_pieces', '<', 'l.pieces')
            ->groupBy('o.store_id', 'l.pack_size_id')->selectRaw('o.store_id, l.pack_size_id, sum(l.pieces - l.received_pieces) AS pieces')->get();
        $pieces = [];
        foreach ($rows as $row) {
            $pieces[$row->store_id][$row->pack_size_id] = (int) $row->pieces;
        }

        return $pieces;
    }
}
