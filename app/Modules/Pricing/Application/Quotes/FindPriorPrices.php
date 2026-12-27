<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Quotes;

use App\Modules\Pricing\Domain\Models\PriceChange;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Domain\Models\VendorPrice;
use App\Modules\Pricing\Domain\Quotes\PriorPrice;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;

/** The lowest price of 30 days for many prices at once, from the price history. */
final class FindPriorPrices
{
    /** @return array<string, PriorPrice> by id of the price row; without an earlier price it is left out */
    public function __invoke(PriceRows $rows): array
    {
        $now = now()->toImmutable();
        $new = fn (StorePrice|VendorPrice $row): bool => $row->started_at !== null && $row->started_at > $now->subDays(PriorPrice::DAYS);
        $own = array_filter($rows->own, $new);
        $vendors = array_filter($rows->vendors, $new);
        $history = [
            ...($own === [] ? [] : $this->history('pack_size_id', array_keys($own), array_values($own)[0]->store_id)),
            ...($vendors === [] ? [] : $this->history('listing_id', array_keys($vendors))),
        ];

        $prior = [];
        foreach ([...array_values($rows->own), ...array_values($rows->vendors)] as $row) {
            if ($row->started_at === null || $row->price_paise === null) {
                continue;
            }
            $lines = $history[$row instanceof StorePrice ? $row->pack_size_id : $row->listing_id] ?? [];
            $prior[$row->id] = PriorPrice::of($row->price_paise, $row->started_at->toImmutable(), $lines, $now);
        }

        return array_filter($prior);
    }

    /**
     * @param  'pack_size_id'|'listing_id'  $key
     * @param  list<string>  $ids
     * @return array<string, list<array{DateTimeImmutable, int}>> by id, oldest first: the last line before the longest possible 30 days, and all since
     */
    private function history(string $key, array $ids, ?string $storeId = null): array
    {
        // A price that started 29 days ago looks back another 30.
        $start = now()->subDays(2 * PriorPrice::DAYS);
        $lines = fn (): Builder => PriceChange::query()->whereIn($key, $ids)->when($storeId !== null, fn (Builder $query) => $query->where('store_id', $storeId));
        $before = $lines()->where('changed_at', '<=', $start)->distinct($key)->orderBy($key)->orderByDesc('changed_at')->orderByDesc('id')->get([$key, 'new_price_paise', 'changed_at']);
        $since = $lines()->where('changed_at', '>', $start)->orderBy('changed_at')->orderBy('id')->get([$key, 'new_price_paise', 'changed_at']);

        $history = [];
        foreach ([...$before, ...$since] as $line) {
            $history[(string) $line->getAttribute($key)][] = [$line->changed_at->toImmutable(), $line->new_price_paise];
        }

        return $history;
    }
}
