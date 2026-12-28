<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Application\Stock\FindPieceValues;
use App\Modules\Inventory\Domain\Enums\CountStatus;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Domain\Models\StockCountLine;
use App\Modules\Inventory\Domain\PieceValue;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/inventory/counts/{stock_count}/finish: to the review, or done when everything is as expected. */
final class FinishCounting
{
    public function __construct(
        private readonly LockCount $counts,
        private readonly FindsPackSizes $packSizes,
        private readonly FindPieceValues $values,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $countId, bool $leaveUncounted): StockCount
    {
        return DB::transaction(function () use ($countId, $leaveUncounted): StockCount {
            $count = $this->counts->counting($countId);
            $left = $count->lines()->whereNull('counted')->count();
            if (! $count->lines()->whereNotNull('counted')->exists()) {
                throw StockException::nothingCounted();
            }
            if ($left > 0 && ! $leaveUncounted) {
                throw StockException::notAllCounted($left);
            }

            /** @var list<string> $different */
            $different = $count->lines()->whereNotNull('counted')->whereColumn('counted', '<>', 'expected')->pluck('pack_size_id')->all();
            $this->keepValues($count, $different);
            $status = $different === [] ? CountStatus::Finished : CountStatus::ToReview;
            // What was not counted is free for the next count.
            StockCountLine::query()->where('count_id', $count->id)
                ->when($status === CountStatus::ToReview, fn ($query) => $query->whereNull('counted'))->update(['open' => false]);
            $count->update(['status' => $status, 'submitted_at' => now()]);
            $this->audit->record('inventory', 'count.finished_counting', 'stock_count', $count->id,
                ['status' => CountStatus::Counting->value], ['status' => $status->value, 'number' => $count->displayNumber(), 'differences' => count($different), 'not_counted' => $left], cityId: $count->city_id, storeId: $count->store_id);

            return $count;
        });
    }

    /**
     * The review and the history show the values of this day.
     *
     * @param  list<string>  $packSizeIds
     */
    private function keepValues(StockCount $count, array $packSizeIds): void
    {
        $values = array_map(fn (PieceValue $value): int => $value->paise, ($this->values)($count->store_id, $this->packSizes->byIds($packSizeIds)));
        if ($values !== []) {
            DB::update('UPDATE inventory.stock_count_lines l SET piece_value_paise = v.value::bigint
                FROM jsonb_each_text(?::jsonb) v WHERE l.count_id = ? AND l.pack_size_id = v.key', [json_encode($values), $count->id]);
        }
    }
}
