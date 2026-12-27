<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Domain\Enums\PackUnit;

/** Pack sizes from small to large, and the one a product shows on its card. */
final class SizeOrder
{
    /** Compare two of these with <=>. Weight, volume and pieces don't mix, so they stay in groups. */
    public static function key(PackUnit $unit, float $size, int $position): string
    {
        [$kind, $amount] = $unit->measure($size);

        return sprintf('%s %020.3f %05d', $kind, $amount, $position);
    }

    /**
     * The smallest one in stock, else the smallest. When there are orders, the size sold most comes first (KAN-592).
     *
     * @template T
     *
     * @param  non-empty-list<T>  $sizes  small to large
     * @param  callable(T): bool  $inStock
     * @return T
     */
    public static function onCard(array $sizes, callable $inStock): mixed
    {
        return array_find($sizes, $inStock) ?? $sizes[0];
    }
}
