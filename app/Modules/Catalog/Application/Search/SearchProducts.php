<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Shop\BuildFilterMenu;
use App\Modules\Catalog\Application\Shop\DescribeShopProducts;
use App\Modules\Catalog\Application\Shop\RangeItem;
use App\Modules\Catalog\Application\Shop\ShopFilters;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Stores\Contracts\Serviceability\ShopPlace;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

/** GET /customer/v1/catalog/search */
final class SearchProducts
{
    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly AnswerSearch $answer,
        private readonly BuildFilterMenu $menu,
        private readonly FindMoreProducts $more,
        private readonly DescribeShopProducts $describe,
    ) {}

    /** @param  list<string>  $categorySlugs  empty = all */
    public function __invoke(ShopPlace $place, string $text, ShopFilters $filters, array $categorySlugs, SearchSort $sort, int $page, int $perPage): SearchPage
    {
        $tree = ($this->tree)();
        $answer = ($this->answer)($place->serviceability, $tree, $text);
        $filters = $filters->inCategories($categorySlugs === [] ? null : $this->idsOf($tree, $categorySlugs));

        $items = array_values(array_map(fn (SearchHit $hit): RangeItem => $hit->item, $answer->hits));
        $found = $sort->sort($filters->apply($items), $answer->hits);
        $shown = array_map(fn (RangeItem $item): string => $item->productId, array_slice($found, ($page - 1) * $perPage, $perPage));
        $sizes = array_filter(array_map(fn (SearchHit $hit): ?string => $hit->sizeId, $answer->hits));
        $newSearch = $page === 1 && $filters->areEmpty();

        return new SearchPage(
            place: $place,
            answer: $answer,
            allProducts: count($items),
            filters: ($this->menu)($items, $filters),
            categories: $this->menu->categories($items, $filters, $tree),
            more: $newSearch ? ($this->more)($place->serviceability, $tree, $answer, SearchSort::BestMatch->sort($items, $answer->hits)) : null,
            products: (new LengthAwarePaginator($this->describe->byIds($place->serviceability, $shown, $sizes), count($found), $perPage, $page,
                ['path' => Paginator::resolveCurrentPath()]))->withQueryString(),
            newSearch: $newSearch,
        );
    }

    /**
     * @param  list<string>  $slugs
     * @return list<string> with everything below; an unknown one gives nothing
     */
    private function idsOf(CategoryTree $tree, array $slugs): array
    {
        $categories = array_filter(array_map($tree->bySlug(...), $slugs));

        return array_values(array_unique(array_merge(...array_values(array_map(fn (Category $category): array => $tree->visibleIds($category), $categories)))));
    }
}
