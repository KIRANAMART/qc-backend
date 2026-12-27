<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Products;

use App\Modules\Catalog\Application\Products\DescribeProducts;
use App\Modules\Catalog\Application\Products\HideProduct;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Http\Requests\Admin\Products\ProductVersionRequest;
use App\Modules\Catalog\Http\Resources\ProductResource;

/**
 * @tags Products
 */
final class HideProductController
{
    /**
     * Take a product off sale.
     *
     * In every city. 409 PRODUCT_IS_DRAFT for a draft, 409 PRODUCT_VERSION_CONFLICT when someone else changed it.
     * Needs permission catalog.products.edit and the "All cities" scope.
     */
    public function __invoke(ProductVersionRequest $request, Product $product, HideProduct $hide, DescribeProducts $describe): ProductResource
    {
        return new ProductResource($describe->one($hide($product, $request->version())));
    }
}
