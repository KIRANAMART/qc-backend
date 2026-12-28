<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Catalog\Contracts\StoreGoods\ClearsShopLists;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Domain\Models\StockItem;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/inventory/stock/{stock_item}/stop-keeping. It leaves the lists of this store and the shop; the ledger stays. ChangeStock brings it back when goods come in. */
final class StopKeeping
{
    public function __construct(
        private readonly LockStock $lock,
        private readonly RecordAudit $audit,
        private readonly ClearsShopLists $shopLists,
    ) {}

    public function __invoke(string $stockItemId): StockItem
    {
        return DB::transaction(function () use ($stockItemId): StockItem {
            $item = $this->lock->one($stockItemId);
            if ($item->on_hand > 0) {
                throw StockException::stillThere($item);
            }
            if ($item->kept) {
                $item->fill(['kept' => false])->save();
                $this->audit->record('inventory', 'stock.stopped_keeping', 'stock_item', $item->id, ['kept' => true], ['kept' => false], cityId: $item->city_id, storeId: $item->store_id);
                $this->shopLists->clearAfterCommit([$item->store_id]);
            }

            return $item;
        });
    }
}
