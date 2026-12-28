<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\GoodsReceiptLine;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;
use Illuminate\Database\Eloquent\Collection;

final class DescribeReceipts
{
    public function __construct(private readonly FindsDarkStores $stores) {}

    /**
     * @param  list<GoodsReceipt>  $receipts
     * @return list<ReceiptView>
     */
    public function many(array $receipts): array
    {
        (new Collection($receipts))->loadMissing(['order', 'supplier']);
        $sums = GoodsReceiptLine::query()->toBase()->whereIn('receipt_id', array_map(fn (GoodsReceipt $receipt): string => $receipt->id, $receipts))
            ->groupBy('receipt_id')->selectRaw('receipt_id, count(*) AS products, count(came) AS counted, coalesce(sum(came - refused), 0) AS kept, sum(refused) AS refused')->get()->keyBy('receipt_id');
        $stores = $this->stores->all();

        return array_map(fn (GoodsReceipt $receipt): ReceiptView => new ReceiptView($receipt, $stores[$receipt->store_id], (int) ($sums[$receipt->id]->products ?? 0),
            (int) ($sums[$receipt->id]->counted ?? 0), (int) ($sums[$receipt->id]->kept ?? 0), (int) ($sums[$receipt->id]->refused ?? 0)), $receipts);
    }
}
