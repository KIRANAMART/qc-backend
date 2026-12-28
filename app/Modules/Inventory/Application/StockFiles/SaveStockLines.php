<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Application\VendorStock\LockedListing;
use App\Modules\Inventory\Application\VendorStock\LockVendorListings;
use App\Modules\Inventory\Application\VendorStock\VendorActor;
use App\Modules\Inventory\Application\VendorStock\VendorStockException;
use App\Modules\Inventory\Application\VendorStock\VendorStockWrite;
use App\Modules\Inventory\Application\VendorStock\WriteListingLevels;
use App\Modules\Inventory\Application\VendorStock\WriteVendorStock;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Domain\Enums\StockFileRowStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Inventory\Domain\Models\StockFileRow;
use App\Modules\Partners\Contracts\VendorShop;

/** Some checked rows of a file, inside a transaction. What changed after the check is left out: the vendor decided on what it saw. */
final class SaveStockLines
{
    public function __construct(
        private readonly LockVendorListings $lock,
        private readonly WriteVendorStock $write,
        private readonly WriteListingLevels $levels,
    ) {}

    /** @param  list<StockFileRow>  $rows */
    public function __invoke(StockFile $file, VendorShop $shop, array $rows): void
    {
        $listings = ($this->lock)($shop, array_map(fn (StockFileRow $row): string => (string) $row->listing_id, $rows));
        $writes = $levels = $done = [];
        foreach ($rows as $row) {
            $id = (string) $row->listing_id;
            try {
                $locked = $listings[$id] ?? throw new CellProblem('sku', "You don't sell this at {$file->location_name} any more");
                $this->mustBeTheSame($row, $locked);
            } catch (CellProblem $problem) {
                $row->update(['status' => StockFileRowStatus::LeftOut, 'problem_column' => $problem->column, 'problem' => mb_substr($problem->getMessage(), 0, 300)]);

                continue;
            }
            $writes[] = new VendorStockWrite($locked->item, $row->new_on_hand, $row->sold_out);
            if ($row->changes_low_at) {
                $levels[$id] = $row->low_at;
            }
            $done[] = $row->id;
        }
        $by = new VendorActor($file->created_by_id, $file->created_by_name);
        ($this->write)($writes, $by, new MovementSource(MovementType::Adjust, StockFile::REF, $file->id, $file->displayNumber(), $by->id, $by->name, note: $file->file_name));
        ($this->levels)($shop->id, $levels, $by);
        StockFileRow::query()->whereKey($done)->toBase()->update(['status' => StockFileRowStatus::Saved->value]);
    }

    /** @throws CellProblem */
    private function mustBeTheSame(StockFileRow $row, LockedListing $locked): void
    {
        $item = $locked->item;
        $now = $item->counted_at === null ? null : $item->on_hand;
        if ($locked->listing->stopped()) {
            throw new CellProblem('sku', 'We took this product off sale after the check');
        }
        if ($row->new_on_hand === null) {
            return;
        }
        if ($now !== $row->old_on_hand) {
            $went = (int) $row->old_on_hand - (int) $now;
            throw new CellProblem('stock', $went > 0 ? "{$went} went out after the check, {$now} ".($now === 1 ? 'is' : 'are').' left' : "The stock changed after the check, it is {$now} now");
        }
        if ($row->new_on_hand < $item->reserved) {
            throw new CellProblem('stock', VendorStockException::belowReservedText($item->reserved));
        }
    }
}
