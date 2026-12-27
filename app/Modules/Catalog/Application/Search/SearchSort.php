<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Shop\RangeItem;
use App\Modules\Catalog\Application\Shop\ShopSort;

/**
 * Orders of search results. Sold out products are last in all of them. Customers are told these rules ("How we sort
 * results"), so change that text together with this. Nobody can pay for a better place.
 */
enum SearchSort: string
{
    /** Fit with the words, then can be ordered now, faster delivery, newest. Sold most here comes in with KAN-592. */
    case BestMatch = 'best_match';
    case PriceLow = 'price_low';
    case PriceHigh = 'price_high';
    case Discount = 'discount';
    case Newest = 'newest';

    /**
     * @param  list<RangeItem>  $items
     * @param  array<string, SearchHit>  $hits  by product id
     * @return list<RangeItem>
     */
    public function sort(array $items, array $hits): array
    {
        if ($this !== self::BestMatch) {
            return ShopSort::from($this->value)->sort($items);
        }

        // PHP sorts are stable, so equal ones keep the order of the shop.
        $items = ShopSort::Recommended->sort($items);
        usort($items, fn (RangeItem $a, RangeItem $b): int => [$b->inStock, $hits[$a->productId]->match->fit] <=> [$a->inStock, $hits[$b->productId]->match->fit]);

        return $items;
    }
}
