<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use Illuminate\Support\Facades\DB;

/** Compares every stock item with the sum of its movements. ChangeStock keeps them equal, so a difference means somebody wrote past it. */
final class CheckLedger
{
    /** @return list<array{stock_item_id: string, store_id: string, pack_size_id: string, on_hand: int, ledger: int}> */
    public function __invoke(): array
    {
        $wrong = DB::select('SELECT i.id, i.store_id, i.pack_size_id, i.on_hand, coalesce(m.pieces, 0) AS ledger
            FROM inventory.stock_items i
            LEFT JOIN (SELECT stock_item_id, sum(quantity) AS pieces FROM inventory.stock_movements GROUP BY stock_item_id) m ON m.stock_item_id = i.id
            WHERE i.on_hand <> coalesce(m.pieces, 0) ORDER BY i.id');

        $list = [];
        foreach ($wrong as $row) {
            $list[] = ['stock_item_id' => $row->id, 'store_id' => $row->store_id, 'pack_size_id' => $row->pack_size_id, 'on_hand' => (int) $row->on_hand, 'ledger' => (int) $row->ledger];
        }

        return $list;
    }
}
