<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Products;

use App\Modules\Catalog\Application\Products\DescribeProducts;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Http\Resources\ProductResource;

/**
 * @tags Products
 */
final class ShowProductController
{
    /**
     * Show a product.
     *
     * By id or number (PR-000482). Needs permission catalog.products.view.
     */
    public function __invoke(Product $product, DescribeProducts $describe): ProductResource
    {
        return new ProductResource($describe->one($product));
    }
}
