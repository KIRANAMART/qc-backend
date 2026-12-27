<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\TaxClasses;

use App\Modules\Catalog\Domain\Models\TaxClass;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/catalog/tax-classes: search finds part of the name or the start of the HSN code. */
final class ListTaxClasses
{
    public function __construct(private readonly DescribeTaxClasses $describe) {}

    /** @return LengthAwarePaginator<int, TaxClassView> */
    public function __invoke(TaxClassFilters $filters): LengthAwarePaginator
    {
        $direction = $filters->descending ? 'desc' : 'asc';

        $page = TaxClass::query()
            ->when($filters->search !== null, function (Builder $query) use ($filters): void {
                $term = addcslashes(mb_strtolower((string) $filters->search), '%_\\');
                $query->where(fn (Builder $q) => $q
                    ->whereRaw('lower(name) like ?', ["%{$term}%"])
                    // "2202 10" is how codes are printed.
                    ->orWhere('hsn_code', 'like', str_replace(' ', '', $term).'%'));
            })
            ->when($filters->gstRate !== null, fn (Builder $query) => $query->where('gst_rate', $filters->gstRate))
            ->when($filters->sort !== 'name', fn (Builder $query) => $query->orderBy($filters->sort, $direction))
            ->orderByRaw('lower(name) '.($filters->sort === 'name' ? $direction : 'asc'))
            ->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();

        return $page->setCollection(collect($this->describe->many(array_values($page->items()))));
    }
}
