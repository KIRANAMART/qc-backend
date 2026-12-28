<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Domain\Models\StockCountLine;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;

final class DescribeCounts
{
    public function __construct(
        private readonly FindsDarkStores $stores,
        private readonly CurrentStaffMember $staff,
    ) {}

    /**
     * @param  list<StockCount>  $counts
     * @return list<CountView>
     */
    public function many(array $counts): array
    {
        $ids = array_map(fn (StockCount $count): string => $count->id, $counts);
        $stores = $this->stores->all();
        $rows = StockCountLine::query()->toBase()->whereIn('count_id', $ids)->groupBy('count_id')->selectRaw(<<<'SQL'
            count_id, count(*) AS products, count(counted) AS counted,
            count(*) FILTER (WHERE counted <> expected) AS differences,
            coalesce(sum(expected - counted) FILTER (WHERE counted < expected), 0) AS missing,
            coalesce(sum(counted - expected) FILTER (WHERE counted > expected), 0) AS extra,
            coalesce(sum((expected - counted) * piece_value_paise) FILTER (WHERE counted < expected), 0) AS missing_paise,
            coalesce(sum((counted - expected) * piece_value_paise) FILTER (WHERE counted > expected), 0) AS extra_paise,
            count(*) FILTER (WHERE counted <> expected AND piece_value_paise IS NULL) AS without_value,
            coalesce(bool_or(counted_by_id = ?), false) AS mine
            SQL, [$this->staff->id()])->get()->keyBy('count_id');
        $before = StockCount::query()->whereKey(array_filter(array_map(fn (StockCount $count): ?string => $count->again_of_id, $counts)))->get()->keyBy('id');
        $after = StockCount::query()->whereIn('again_of_id', $ids)->get()->keyBy('again_of_id');

        return array_map(function (StockCount $count) use ($rows, $stores, $before, $after): CountView {
            $row = $rows->get($count->id);

            return new CountView($count, $stores[$count->store_id], $row === null ? new CountTotals : new CountTotals(
                (int) $row->products, (int) $row->counted, (int) $row->differences, (int) $row->missing, (int) $row->extra,
                (int) $row->missing_paise, (int) $row->extra_paise, (int) $row->without_value,
            ), $count->again_of_id === null ? null : $before->get($count->again_of_id), $after->get($count->id), (bool) $row?->mine);
        }, $counts);
    }

    public function one(StockCount $count): CountView
    {
        return $this->many([$count])[0];
    }
}
