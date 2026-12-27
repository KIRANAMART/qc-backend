<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorCatalog;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Listings\ShopCategories;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** GET /vendor/v1/catalog/brands: for the filter, and as suggestions in the request form. */
final class ListShopBrands
{
    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly SearchCatalog $search,
    ) {}

    /** @return LengthAwarePaginator<int, Brand> A to Z */
    public function __invoke(VendorShop $shop, ?string $search, bool $withProducts, int $perPage): LengthAwarePaginator
    {
        $products = fn (): Builder => $this->search->in(ShopCategories::ids(ShopCategories::sellable(($this->tree)(), $shop)));

        return Brand::query()->where('status', CatalogStatus::Active)
            ->when($search !== null, fn (Builder $query) => $query->whereRaw('lower(name) like ?', ['%'.addcslashes(mb_strtolower((string) $search), '%_\\').'%']))
            ->when($withProducts, fn (Builder $query) => $query->whereIn('id', $products()->select('brand_id')->whereNotNull('brand_id')))
            ->orderByRaw('lower(name)')->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
