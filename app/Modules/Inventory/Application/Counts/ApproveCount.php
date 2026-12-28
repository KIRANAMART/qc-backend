<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\LockStock;
use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Domain\Enums\CountScope;
use App\Modules\Inventory\Domain\Enums\CountStatus;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Domain\Models\StockCountLine;
use App\Modules\Inventory\Domain\Models\StockItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * POST /admin/v1/inventory/counts/{stock_count}/approve. It adds the difference to the stock of now and never overwrites it:
 * the store went on selling since it was counted. All lines or none.
 */
final class ApproveCount
{
    public function __construct(
        private readonly LockCount $counts,
        private readonly MayDecideCount $may,
        private readonly StoresInScope $stores,
        private readonly LockStock $lock,
        private readonly ChangeStock $change,
        private readonly OpenCounts $open,
        private readonly OpenCount $openCount,
        private readonly FindsPackSizes $packSizes,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    /** @param  list<string>  $recountLineIds  lines with a difference that nobody believes: a new count starts for them */
    public function __invoke(string $countId, array $recountLineIds): StockCount
    {
        return DB::transaction(function () use ($countId, $recountLineIds): StockCount {
            $count = $this->counts->toReview($countId);
            $this->may->check($count);
            $lines = $count->lines()->whereNotNull('counted')->whereColumn('counted', '<>', 'expected')->orderBy('position')->get()->keyBy('id');
            $again = $lines->only($recountLineIds);
            if ($again->count() !== count($recountLineIds)) {
                throw new ModelNotFoundException;
            }
            $this->apply($count, array_values($lines->except($recountLineIds)->all()));

            $count->lines()->update(['open' => false]);
            $count->update(['status' => CountStatus::Finished, 'decided_by_id' => $this->staff->id(), 'decided_by_name' => $this->staff->name(), 'decided_at' => now()]);
            $this->audit->record('inventory', $this->may->countedHere($count) ? 'count.approved_own' : 'count.approved', 'stock_count', $count->id,
                ['status' => CountStatus::ToReview->value], ['status' => CountStatus::Finished->value, 'number' => $count->displayNumber(), 'changed_products' => $lines->count() - $again->count(), 'count_again' => $again->count()],
                cityId: $count->city_id, storeId: $count->store_id);
            if ($again->isNotEmpty()) {
                $count->lines()->whereKey($recountLineIds)->update(['recount' => true]);
                $this->countAgain($count, array_values($again->pluck('pack_size_id')->all()));
            }

            return $count;
        });
    }

    /** @param  list<StockCountLine>  $lines */
    private function apply(StockCount $count, array $lines): void
    {
        if ($lines === []) {
            return;
        }
        $items = $this->lock->orOpen($this->stores->one($count->store_id), array_column(array_map(fn (StockCountLine $line): array => [$line->pack_size_id, $line->product_id], $lines), 1, 0));
        $blocked = array_values(array_filter($lines, fn (StockCountLine $line): bool => $line->isBlockedBy($items[$line->pack_size_id])));
        if ($blocked !== []) {
            throw StockException::reservedInTheWay($this->describe($blocked, $items));
        }
        ($this->change)(array_map(fn (StockCountLine $line): StockChange => StockChange::move($items[$line->pack_size_id], $line->difference(), new MovementSource(
            MovementType::Count, StockCount::REF, $count->id, $count->displayNumber(), $line->counted_by_id, $line->counted_by_name, $this->staff->name(),
        )), $lines));
    }

    /**
     * @param  list<StockCountLine>  $lines
     * @param  array<string, StockItem>  $items
     * @return list<array{line_id: string, product: string|null, counted: int, reserved: int}>
     */
    private function describe(array $lines, array $items): array
    {
        $packSizes = $this->packSizes->byIds(array_map(fn (StockCountLine $line): string => $line->pack_size_id, $lines));

        return array_map(fn (StockCountLine $line): array => [
            'line_id' => $line->id, 'product' => ($packSizes[$line->pack_size_id] ?? null)?->label(), 'counted' => (int) $line->counted, 'reserved' => $items[$line->pack_size_id]->reserved,
        ], $lines);
    }

    /** @param  list<string>  $packSizeIds  also with five open counts: these lines are left over from this one */
    private function countAgain(StockCount $count, array $packSizeIds): void
    {
        $this->open->lock($count->store_id);
        ($this->openCount)(new CountChoice($count->store_id, CountScope::Products, packSizeIds: $packSizeIds), new CountPlan($packSizeIds, "Counting again: {$count->displayNumber()}"), $count->city_id, $count);
    }
}
