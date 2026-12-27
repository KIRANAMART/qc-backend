<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

/**
 * Orders a customer can pick. Sold out products are last in all of them, and equal ones follow Recommended. Customers
 * are told these rules ("How we sort products"), so change that text together with this.
 */
enum ShopSort: string
{
    /** Can be ordered now, then faster delivery, then the newest product. Sold most here comes in between with KAN-592. */
    case Recommended = 'recommended';
    case PriceLow = 'price_low';
    case PriceHigh = 'price_high';
    case Discount = 'discount';
    case Newest = 'newest';

    /**
     * @param  list<RangeItem>  $items
     * @return list<RangeItem>
     */
    public function sort(array $items): array
    {
        $rank = fn (RangeItem $item): array => [
            $item->inStock ? 0 : 1,
            match ($this) {
                self::Recommended => 0,
                self::PriceLow => $item->pricePaise,
                self::PriceHigh => -$item->pricePaise,
                self::Discount => -$item->offPercent,
                self::Newest => -$item->number,
            },
            $item->canSellNow ? 0 : 1,
            $item->deliveryMinutes,
            -$item->number,
        ];
        $ranks = array_map($rank, $items);
        array_multisort($ranks, $items);

        return $items;
    }
}
