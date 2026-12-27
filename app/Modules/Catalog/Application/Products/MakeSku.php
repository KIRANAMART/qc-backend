<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;

/** PR-000482-1, PR-000482-2, ... : the first number nobody uses, also not further down in the same form. */
final class MakeSku
{
    /** @param  list<PackSizeData>  $packSizes */
    public function for(Product $product, array $packSizes): string
    {
        $prefix = $product->displayNumber().'-';
        $taken = [
            ...ProductVariant::query()->where('sku', 'like', $prefix.'%')->pluck('sku')->all(),
            ...array_map(fn (PackSizeData $packSize): ?string => $packSize->sku, $packSizes),
        ];

        for ($number = 1; in_array($prefix.$number, $taken, true); $number++);

        return $prefix.$number;
    }
}
