<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/catalog/brands, A to Z by default. */
final class ListBrands
{
    public function __construct(private readonly DescribeBrands $describe) {}

    /** @return LengthAwarePaginator<int, BrandView> */
    public function __invoke(BrandFilters $filters): LengthAwarePaginator
    {
        $direction = $filters->descending ? 'desc' : 'asc';

        $page = Brand::query()
            ->when($filters->search !== null, fn (Builder $query) => $query
                ->whereRaw('lower(name) like ?', ['%'.addcslashes(mb_strtolower((string) $filters->search), '%_\\').'%']))
            ->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status))
            ->when($filters->registered !== null, fn (Builder $query) => $query->whereNull('registered_at', not: (bool) $filters->registered))
            ->when($filters->sort !== 'name', fn (Builder $query) => $filters->sort === 'products'
                ? $query->orderBy(Product::query()->selectRaw('count(*)')->whereColumn('brand_id', 'catalog.brands.id'), $direction)
                : $query->orderBy($filters->sort, $direction))
            ->orderByRaw('lower(name) '.($filters->sort === 'name' ? $direction : 'asc'))
            ->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();

        return $page->setCollection(collect($this->describe->many(array_values($page->items()))));
    }
}
