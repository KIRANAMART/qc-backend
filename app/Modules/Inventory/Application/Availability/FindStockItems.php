<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Availability;

use App\Modules\Inventory\Contracts\Stock\StockLine;
use App\Modules\Inventory\Domain\Models\StockItem;
use Illuminate\Database\Eloquent\Builder;

/** The stock items behind the lines of a cart or an order, our own and those of vendors. */
final class FindStockItems
{
    /**
     * @param  list<StockLine>  $lines
     * @return array<string, StockItem> StockLine::key() => item; what nobody ever had is left out
     */
    public function __invoke(array $lines): array
    {
        return $lines === [] ? [] : self::byKey(self::query($lines));
    }

    /**
     * Locked until the transaction ends, always in the order of the ids like LockStock.
     *
     * @param  non-empty-list<StockLine>  $lines
     * @return array<string, StockItem>
     */
    public function locked(array $lines): array
    {
        return self::byKey(self::query($lines)->orderBy('id')->lockForUpdate());
    }

    /**
     * @param  non-empty-list<StockLine>  $lines
     * @return Builder<StockItem>
     */
    private static function query(array $lines): Builder
    {
        $own = $vendors = [];
        foreach ($lines as $line) {
            if ($line->listingId === null) {
                $own[(string) $line->storeId][] = $line->packSizeId;
            } else {
                $vendors[] = $line->listingId;
            }
        }

        return StockItem::query()->where(function (Builder $query) use ($own, $vendors): void {
            foreach ($own as $storeId => $packSizeIds) {
                $query->orWhere(fn (Builder $ours) => $ours->whereNull('vendor_id')->where('store_id', $storeId)->whereIn('pack_size_id', $packSizeIds));
            }
            if ($vendors !== []) {
                $query->orWhereIn('listing_id', $vendors);
            }
        });
    }

    /**
     * @param  Builder<StockItem>  $query
     * @return array<string, StockItem>
     */
    private static function byKey(Builder $query): array
    {
        // Has the form of StockLine::key(), so a line with a wrong store or pack size finds nothing.
        return $query->get()->keyBy(fn (StockItem $item): string => "{$item->pack_size_id}|{$item->listing_id}|{$item->store_id}")->all();
    }
}
