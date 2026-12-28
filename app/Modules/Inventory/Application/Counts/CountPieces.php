<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Inventory\Domain\Models\StockCountLine;
use App\Modules\Inventory\Domain\Models\StockItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** PUT /admin/v1/inventory/counts/{stock_count}/lines/{count_line}. Several people can count in the same list; the later count of a line wins. */
final class CountPieces
{
    public function __construct(
        private readonly LockCount $counts,
        private readonly ExpectedOnShelf $expected,
        private readonly CurrentStaffMember $staff,
    ) {}

    /** @param  int|null  $pieces  null = not counted after all */
    public function __invoke(string $countId, string $lineId, ?int $pieces, ?Carbon $countedAt): StockCountLine
    {
        return DB::transaction(function () use ($countId, $lineId, $pieces, $countedAt): StockCountLine {
            $count = $this->counts->counting($countId);
            $line = StockCountLine::query()->where('count_id', $count->id)->findOrFail($lineId);
            // The clock of a phone may be wrong, but nobody counted before the list was there or in the future.
            $moment = ($countedAt ?? now())->max($count->created_at)->min(now());
            if ($line->counted_at !== null && $moment->lt($line->counted_at)) {
                return $line;
            }
            // A sale waits until this is saved, so the number and the movements belong together.
            $item = $pieces === null ? null : StockItem::ours()->where('store_id', $line->store_id)->where('pack_size_id', $line->pack_size_id)->lockForUpdate()->first();
            $line->fill($pieces === null ? ['counted' => null, 'expected' => null, 'counted_by_id' => null, 'counted_by_name' => null, 'counted_at' => null] : [
                'counted' => $pieces, 'expected' => $this->expected->at($item, $moment),
                'counted_by_id' => $this->staff->id(), 'counted_by_name' => $this->staff->name(), 'counted_at' => $moment,
            ])->save();
            $count->update(['last_counted_at' => now()]);

            return $line;
        });
    }
}
