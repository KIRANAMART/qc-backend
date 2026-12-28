<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Products\PackSizesOnSale;
use App\Modules\Catalog\Contracts\Listings\FindsOffers;
use App\Modules\Catalog\Domain\Enums\PackUnit;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use App\Modules\Stores\Contracts\Serviceability\ServiceableVendorLocation;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Everything sold at a place in one main category, sold out products too. Kept for a minute per store and delivering
 * vendor shops, so everybody in the same area shares it. A changed price clears it (ShopListRounds); stock and hidden
 * products are at most that old. The cards themselves are always read fresh (DescribeShopProducts).
 */
final class LoadRange
{
    /** Up to here it is faster to read only the asked products than to load and keep the whole category. */
    private const FEW = 300;

    public function __construct(
        private readonly FindsOffers $offers,
        private readonly PackSizesOnSale $onSale,
        private readonly ShopListRounds $rounds,
        private readonly Repository $cache,
        private readonly int $seconds,
    ) {}

    /** @return list<RangeItem> newest product first */
    public function __invoke(Serviceability $place, CategoryTree $tree, Category $main): array
    {
        return self::items($this->cache->remember($this->key($place, $main), $this->seconds,
            fn (): array => array_map(fn (RangeItem $item): array => $item->toArray(), $this->load($place, $tree->visibleIds($main)))));
    }

    /**
     * Only these products of the main category. For search.
     *
     * @param  array<string, mixed>  $products  by product id
     * @return list<RangeItem> newest product first
     */
    public function only(Serviceability $place, CategoryTree $tree, Category $main, array $products): array
    {
        $kept = $this->cache->get($this->key($place, $main));
        if (! is_array($kept) && count($products) <= self::FEW) {
            return $this->load($place, $tree->visibleIds($main), array_keys($products));
        }

        return array_values(array_filter(is_array($kept) ? self::items($kept) : $this($place, $tree, $main), fn (RangeItem $item): bool => isset($products[$item->productId])));
    }

    /**
     * @param  list<array{string, int, string, string|null, string|null, string|null, int, int, bool, bool, bool, int}>  $rows
     * @return list<RangeItem>
     */
    private static function items(array $rows): array
    {
        return array_map(fn (array $row): RangeItem => new RangeItem(...$row), $rows);
    }

    private function key(Serviceability $place, Category $main): string
    {
        return "catalog.shop.range.v1.{$main->id}.".self::placeKey($place).".{$this->rounds->at($place)}";
    }

    /**
     * @param  list<string>  $categoryIds
     * @param  list<string>|null  $productIds  null = all
     * @return list<RangeItem>
     */
    private function load(Serviceability $place, array $categoryIds, ?array $productIds = null): array
    {
        $rows = $this->onSale->in($categoryIds)
            ->when($productIds !== null, fn (Builder $query) => $query->whereIn('p.id', $productIds))
            ->leftJoinSub($this->answers('food_type'), 'food', 'food.product_id', '=', 'p.id')
            ->leftJoinSub($this->answers('country_of_origin'), 'origin', 'origin.product_id', '=', 'p.id')
            ->orderByDesc('p.number')
            ->get(['v.id', 'v.product_id', 'v.size', 'v.unit', 'v.position', 'v.mrp_paise', 'p.number', 'p.category_id', 'p.brand_id',
                'p.sold_as', 'food.code as food_type', 'origin.code as country']);
        $offers = $this->offers->at($place, array_values($rows->pluck('id')->all()));

        $products = [];
        foreach ($rows as $row) {
            if (isset($offers[$row->id])) {
                $products[$row->product_id][SizeOrder::key(PackUnit::from($row->unit), (float) $row->size, $row->position)] = $row;
            }
        }

        $items = [];
        foreach ($products as $sizes) {
            ksort($sizes);
            $shown = SizeOrder::onCard(array_values($sizes), fn (object $size): bool => $offers[$size->id][0]->inStock());
            $items[] = RangeItem::of($shown, $offers[$shown->id][0]);
        }

        return $items;
    }

    private function answers(string $attribute): Builder
    {
        return DB::table('catalog.product_answers as answer')
            ->join('catalog.attributes as a', 'a.id', '=', 'answer.attribute_id')
            ->join('catalog.attribute_values as value', 'value.id', '=', 'answer.value_id')
            ->where('a.code', $attribute)
            ->select(['answer.product_id', 'value.code']);
    }

    /** The same for everybody who gets the same products, prices and delivery times. */
    public static function placeKey(Serviceability $place): string
    {
        $shops = array_map(fn (ServiceableVendorLocation $shop): array => [$shop->id, $shop->deliveryMinutes, $shop->openNow], $place->vendorLocations);
        sort($shops);

        return hash('sha256', (string) json_encode([$place->store?->id, $place->serviceable, $place->etaMinutes, $shops]));
    }
}
