<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\PackSizes;

use App\Modules\Catalog\Application\Products\ChangeProduct;
use App\Modules\Catalog\Contracts\PackSizes\ChangesMrp;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;

final class ChangeMrp implements ChangesMrp
{
    public function __construct(private readonly ChangeProduct $change) {}

    public function to(string $packSizeId, int $mrpPaise): void
    {
        $product = ProductVariant::query()->with('product')->findOrFail($packSizeId)->product;
        $this->change->run($product, $product->version, 'product.updated', function (Product $product) use ($packSizeId, $mrpPaise): void {
            $product->variants->firstWhere('id', $packSizeId)?->update(['mrp_paise' => $mrpPaise]);
        });
    }
}
