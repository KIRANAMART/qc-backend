<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorCatalog;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Listings\ShopCategories;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Database\Eloquent\Builder;

/** GET /vendor/v1/catalog/products: what this vendor can add to its shop, A to Z. */
final class BrowseCatalog
{
    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly SearchCatalog $search,
        private readonly DescribeCatalogProducts $describe,
    ) {}

    public function __invoke(VendorShop $shop, CatalogFilters $filters): CatalogPage
    {
        $tree = ($this->tree)();
        $categories = ShopCategories::ids(ShopCategories::sellable($tree, $shop));
        if ($filters->categoryId !== null) {
            $categories = array_values(array_intersect($categories, $tree->idsBelow($filters->categoryId)));
        }
        $added = ProductVariant::query()->select('product_id')->whereIn('id', VendorListing::query()->select('variant_id')
            ->where('vendor_id', $shop->id)->whereNull('location_id', not: $shop->usesOwnLocations));

        $page = $this->search->in($categories, $filters->search)
            ->when($filters->brandId !== null, fn (Builder $query) => $query->where('brand_id', $filters->brandId))
            ->when($filters->added !== null, fn (Builder $query) => $query->whereIn('id', $added, not: $filters->added === false))
            ->orderByRaw('lower(name)')->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();
        $nothing = $page->total() === 0 && $filters->search !== null;

        /** @var list<Product> $products */
        $products = array_values($page->items());

        return new CatalogPage(
            $page->setCollection(collect($this->describe->many($shop, $products))),
            $nothing ? $this->outsideGroups($tree, $shop, (string) $filters->search) : [],
        );
    }

    /** @return list<string> */
    private function outsideGroups(CategoryTree $tree, VendorShop $shop, string $search): array
    {
        $names = $this->search->in(ShopCategories::ids(ShopCategories::closed($tree, $shop)), $search)->toBase()->distinct()->pluck('category_id')
            ->map(fn (mixed $id): ?Category => $tree->find((string) $id))->filter()
            ->map(fn (Category $category): string => $tree->path($category)[0]->name);

        return array_values($names->unique()->sort()->all());
    }
}
