<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\SellUntil;

/** The batch that goods of a receipt go into. The same number, date, MRP and cost is the same batch. */
final class OpenBatch
{
    /** @param  array{pieces: int, batch_number: string|null, expires_on: string|null, mrp_paise: int|null}  $goods */
    public function __invoke(StockItem $item, array $goods, GoodsReceipt $receipt, int $costPaise, ?int $shelfLifeDays): StockBatch
    {
        // Without a number on the pack, the receipt is the number.
        $same = ['batch_number' => $goods['batch_number'] ?? $receipt->displayNumber(), 'expires_on' => $goods['expires_on'], 'mrp_paise' => $goods['mrp_paise'], 'cost_paise' => $costPaise];

        return StockBatch::query()->where('stock_item_id', $item->id)->where($same)->orderBy('seq')->first() ?? StockBatch::query()->create([
            ...$same, 'stock_item_id' => $item->id, 'store_id' => $item->store_id, 'city_id' => $item->city_id, 'pack_size_id' => $item->pack_size_id, 'product_id' => $item->product_id,
            'sell_until' => $goods['expires_on'] === null ? null : SellUntil::of($goods['expires_on'], $shelfLifeDays),
            'received_on' => IndianDay::today(), 'receipt_id' => $receipt->id, 'supplier_name' => $receipt->supplier->name,
        ]);
    }
}
