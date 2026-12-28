<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

use App\Modules\Inventory\Domain\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /admin/v1/inventory/suppliers: A to Z. */
final class ListSuppliers
{
    public function __construct(
        private readonly SuppliersInScope $suppliers,
        private readonly DescribeSuppliers $describe,
    ) {}

    public function __invoke(SupplierFilters $filters): SupplierPage
    {
        $found = $this->suppliers->query()
            ->when($filters->cityId !== null, fn (Builder $query) => $query->whereHas('cities', fn (Builder $city) => $city->where('city_id', $filters->cityId)))
            ->when($filters->words !== null, fn (Builder $query) => $this->search($query, (string) $filters->words));
        $active = $found->clone()->where('active', true)->count();
        $all = $found->clone()->count();
        $page = $found->when($filters->active !== null, fn (Builder $query) => $query->where('active', $filters->active))
            ->orderByRaw('lower(name)')->orderBy('id')->paginate($filters->perPage);

        return new SupplierPage(new LengthAwarePaginator($this->describe->many(array_values($page->items())), $page->total(), $page->perPage(), $page->currentPage()),
            ['all' => $all, 'active' => $active, 'switched_off' => $all - $active]);
    }

    /** @param  Builder<Supplier>  $query */
    private function search(Builder $query, string $words): void
    {
        if (preg_match('/^SU-0*([0-9]{1,9})$/i', $words, $number) === 1) {
            $query->where('number', (int) $number[1]);

            return;
        }
        $like = '%'.addcslashes(mb_strtolower($words), '%_\\').'%';
        $digits = preg_replace('/\D+/', '', $words) ?? '';
        $query->where(fn (Builder $any) => $any->whereRaw('lower(name) like ?', [$like])->orWhereRaw('lower(legal_name) like ?', [$like])->orWhereRaw('lower(gstin) like ?', [$like])
            ->when(strlen($digits) >= 4 && preg_match('/[a-z]/i', $words) !== 1, fn (Builder $phone) => $phone->orWhere('phone', 'like', "%{$digits}%")));
    }
}
