<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Inventory\Domain\Enums\CountStatus;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Domain\Models\StockCountLine;
use App\Modules\Inventory\Domain\Models\StockItem;

final class DescribeCountLines
{
    public function __construct(private readonly FindsPackSizes $packSizes) {}

    /**
     * @param  list<StockCountLine>  $lines
     * @return list<CountLineView>
     */
    public function many(StockCount $count, array $lines): array
    {
        $ids = array_map(fn (StockCountLine $line): string => $line->pack_size_id, $lines);
        [$packSizes, $pictures] = [$this->packSizes->byIds($ids), $this->packSizes->pictures($ids)];
        $items = $count->status === CountStatus::ToReview ? StockItem::ours()->where('store_id', $count->store_id)->whereIn('pack_size_id', $ids)->get()->keyBy('pack_size_id')->all() : [];

        return array_map(fn (StockCountLine $line): CountLineView => new CountLineView(
            $line, $packSizes[$line->pack_size_id] ?? null, $pictures[$line->pack_size_id] ?? null, $count->submitted_at !== null, $items[$line->pack_size_id] ?? null), $lines);
    }
}
