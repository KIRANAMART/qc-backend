<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use Illuminate\Database\Eloquent\Builder;

/**
 * GET /admin/v1/stores: only stores inside the signed-in staff member's scope (all, their cities, or
 * their own stores), A to Z by default.
 */
final class ListStores
{
    public function __construct(
        private readonly CurrentStaffScope $scope,
        private readonly FindsStoreSetup $setup,
    ) {}

    public function __invoke(StoreFilters $filters): StorePage
    {
        $query = $this->matching($filters);
        $direction = $filters->descending ? 'desc' : 'asc';

        $page = (clone $query)
            ->with(['city', 'latestStatusChange'])
            ->when($filters->sort === 'city', fn (Builder $q) => $q->orderBy(
                City::query()->selectRaw('lower(cities.name)')->whereColumn('stores.cities.id', 'stores.dark_stores.city_id'), $direction))
            ->when($filters->sort === 'status', fn (Builder $q) => $q->orderBy('status', $direction))
            ->orderByRaw('lower(name) '.($filters->sort === 'name' ? $direction : 'asc'))
            ->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();

        /** @var list<DarkStore> $stores */
        $stores = array_values($page->items());
        $setup = $this->setup->forStores(array_map(fn (DarkStore $store): string => $store->id, $stores));

        return new StorePage(
            $page->setCollection(collect($stores)->map(fn (DarkStore $store): StoreView => new StoreView($store, $setup[$store->id] ?? new StoreSetup))),
            $this->statusCounts($query),
        );
    }

    /** @return Builder<DarkStore> */
    private function matching(StoreFilters $filters): Builder
    {
        $storeIds = $this->scope->storeIds();
        $cityIds = $this->scope->cityIds();

        return DarkStore::query()
            ->when($storeIds !== null, fn (Builder $query) => $query->whereKey($storeIds))
            ->when($storeIds === null && $cityIds !== null, fn (Builder $query) => $query->whereIn('city_id', $cityIds))
            ->when($filters->search !== null, function (Builder $query) use ($filters): void {
                $term = addcslashes(mb_strtolower((string) $filters->search), '%_\\');
                $query->where(fn (Builder $q) => $q
                    ->whereRaw('lower(name) like ?', ["%{$term}%"])
                    ->orWhereRaw('lower(code) like ?', ["%{$term}%"])
                    ->orWhere('pincode', 'like', "{$term}%"));
            })
            ->when($filters->cityId !== null, fn (Builder $query) => $query->where('city_id', $filters->cityId))
            ->when($filters->type !== null, fn (Builder $query) => $query->where('type', $filters->type))
            ->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status));
    }

    /**
     * @param  Builder<DarkStore>  $query
     * @return array{setup: int, open: int, closed: int}
     */
    private function statusCounts(Builder $query): array
    {
        $counts = $query->toBase()->selectRaw('status, count(*) as stores')->groupBy('status')->pluck('stores', 'status');

        return [
            'setup' => (int) $counts->get(StoreStatus::Setup->value, 0),
            'open' => (int) $counts->get(StoreStatus::Open->value, 0),
            'closed' => (int) $counts->get(StoreStatus::Closed->value, 0),
        ];
    }
}
