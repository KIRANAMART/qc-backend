<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Shop\Discount;
use App\Modules\Catalog\Application\Shop\LoadRange;
use App\Modules\Catalog\Application\Shop\SizeOrder;
use App\Modules\Catalog\Contracts\Listings\FindsOffers;
use App\Modules\Catalog\Domain\Enums\PackUnit;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use Illuminate\Support\Facades\DB;

/** Which matches are sold at a place. A typed size is preferred: when anything has it, only that is shown. */
final class FindHits
{
    public function __construct(
        private readonly LoadRange $range,
        private readonly FindsOffers $offers,
    ) {}

    /**
     * @param  array<string, ProductMatch>  $matches  by product id
     * @return list<SearchHit>
     */
    public function __invoke(Serviceability $place, CategoryTree $tree, array $matches, SearchTerms $terms): array
    {
        [$mains, $wanted] = [[], []];
        foreach ($matches as $match) {
            $category = $tree->find($match->categoryId);
            if ($category !== null) {
                $main = $tree->path($category)[0];
                $mains[$main->id] = $main;
                $wanted[$main->id][$match->productId] = $match;
            }
        }

        $hits = [];
        foreach ($mains as $id => $main) {
            foreach ($this->range->only($place, $tree, $main, $wanted[$id]) as $item) {
                $hits[] = new SearchHit($item, $matches[$item->productId]);
            }
        }
        if ($terms->size === null) {
            return $hits;
        }
        $withSize = $this->withSize($place, $hits, $terms->size);

        return $withSize === [] && $terms->parts !== [] ? $hits : $withSize;
    }

    /**
     * @param  list<SearchHit>  $hits
     * @return list<SearchHit>
     */
    private function withSize(Serviceability $place, array $hits, SearchSize $size): array
    {
        $rows = DB::table('catalog.product_variants as v')
            ->join('catalog.products as p', 'p.id', '=', 'v.product_id')
            ->whereIn('v.product_id', array_map(fn (SearchHit $hit): string => $hit->item->productId, $hits))
            ->where('v.status', 'active')->whereNull('v.deleted_at')
            ->get(['v.id', 'v.product_id', 'v.size', 'v.unit', 'v.position', 'v.mrp_paise', 'p.sold_as'])
            ->filter(fn (object $row): bool => $size->fits((float) $row->size, PackUnit::from($row->unit)));
        $offers = $this->offers->at($place, array_values($rows->pluck('id')->all()));

        // Two flavours can have the same size: like on every card, the first one in stock.
        $sizes = [];
        foreach ($rows->sortBy('position') as $row) {
            if (isset($offers[$row->id])) {
                $sizes[$row->product_id][] = $row;
            }
        }

        $withSize = [];
        foreach ($hits as $hit) {
            if (isset($sizes[$hit->item->productId])) {
                $shown = SizeOrder::onCard($sizes[$hit->item->productId], fn (object $row): bool => $offers[$row->id][0]->inStock());
                $offer = $offers[$shown->id][0];
                $off = Discount::percent($offer->pricePaise, $shown->sold_as === 'loose' ? null : $shown->mrp_paise);
                $withSize[] = new SearchHit($hit->item->withOffer($offer, $off), $hit->match, $shown->id);
            }
        }

        return $withSize;
    }
}
