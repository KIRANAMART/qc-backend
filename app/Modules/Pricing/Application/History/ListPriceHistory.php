<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\History;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\Models\PriceChange;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\CursorPaginator;

/** GET /admin/v1/pricing/history, newest first. Lines outside the scope of the staff member are left out. */
final class ListPriceHistory
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly CurrentStaffScope $scope,
        private readonly FindsPackSizes $packSizes,
    ) {}

    /** @return CursorPaginator<int, PriceChange> */
    public function __invoke(HistoryFilters $filters): CursorPaginator
    {
        $lines = PriceChange::query()->where('changed_at', '>=', $filters->from)->where('changed_at', '<', $filters->until);
        if ($filters->of === 'stores') {
            $stores = $this->stores->all();
            if ($filters->storeId !== null) {
                $stores = [$filters->storeId => $this->stores->one($filters->storeId)];
            }
            $lines->whereIn('store_id', array_keys(array_filter($stores, fn (DarkStoreSummary $store): bool => $filters->cityId === null || $store->cityId === $filters->cityId)));
        } else {
            $lines->whereNotNull('listing_id')
                // Staff of one store have nothing to do with vendors.
                ->when(! $this->scope->coversAllCities(), fn (Builder $query) => $query->whereIn('city_id', $this->scope->cityIds() ?? []))
                ->when($filters->cityId !== null, fn (Builder $query) => $query->where('city_id', $filters->cityId))
                ->when($filters->vendorId !== null, fn (Builder $query) => $query->where('vendor_id', $filters->vendorId))
                ->when($filters->listingId !== null, fn (Builder $query) => $query->where('listing_id', $filters->listingId));
        }

        return $lines
            ->when($filters->packSizeId !== null, fn (Builder $query) => $query->where('pack_size_id', $filters->packSizeId))
            ->when($filters->words !== null, fn (Builder $query) => $query->whereIn('pack_size_id', $this->packSizes->search(new PackSizeSearch(words: $filters->words, activeOnly: false))))
            ->when($filters->source !== null, fn (Builder $query) => $query->where('source', $filters->source))
            ->orderByDesc('changed_at')->orderByDesc('id')
            ->cursorPaginate($filters->perPage)
            ->withQueryString();
    }
}
