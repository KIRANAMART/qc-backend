<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/stores/cities: only cities inside the signed-in staff member's scope, A to Z by default. */
final class ListCities
{
    public function __construct(
        private readonly CurrentStaffScope $scope,
        private readonly DescribeCities $describe,
    ) {}

    /** @return LengthAwarePaginator<int, CityView> */
    public function __invoke(CityFilters $filters): LengthAwarePaginator
    {
        $cityIds = $this->scope->cityIds();
        $direction = $filters->descending ? 'desc' : 'asc';

        $page = City::query()
            ->when($cityIds !== null, fn (Builder $query) => $query->whereKey($cityIds))
            ->when($filters->search !== null, function (Builder $query) use ($filters): void {
                $term = '%'.addcslashes(mb_strtolower((string) $filters->search), '%_\\').'%';
                $query->where(fn (Builder $q) => $q
                    ->whereRaw('lower(name) like ?', [$term])
                    ->orWhereRaw('lower(state) like ?', [$term])
                    ->orWhereRaw('lower(code) like ?', [$term]));
            })
            ->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status))
            ->when($filters->sort !== 'name', fn (Builder $query) => $query->orderBy($filters->sort, $direction))
            ->orderByRaw('lower(name) '.($filters->sort === 'name' ? $direction : 'asc'))
            ->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();

        return $page->setCollection(collect($this->describe->many(array_values($page->items()))));
    }
}
