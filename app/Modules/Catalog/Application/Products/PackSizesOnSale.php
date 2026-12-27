<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Pack sizes that nothing in the catalog holds back: product, size and brand are active. Aliases: v pack size, p product, b brand. */
final class PackSizesOnSale
{
    /** @param  list<string>  $categoryIds  visible ones only, see CategoryTree::visibleIds() */
    public function in(array $categoryIds): Builder
    {
        return DB::table('catalog.product_variants as v')
            ->join('catalog.products as p', 'p.id', '=', 'v.product_id')
            ->leftJoin('catalog.brands as b', 'b.id', '=', 'p.brand_id')
            ->whereNull('v.deleted_at')
            ->whereNull('p.deleted_at')
            ->where('v.status', 'active')
            ->where('p.status', 'active')
            ->where(fn (Builder $brand) => $brand->whereNull('b.id')->orWhere('b.status', 'active'))
            ->whereIn('p.category_id', $categoryIds);
    }
}
