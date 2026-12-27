<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Products;

use App\Modules\Catalog\Application\Products\ActivateProduct;
use App\Modules\Catalog\Application\Products\DescribeProducts;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Http\Requests\Admin\Products\ProductVersionRequest;
use App\Modules\Catalog\Http\Resources\ProductResource;

/**
 * @tags Products
 */
final class ActivateProductController
{
    /**
     * Put a product on sale.
     *
     * A draft or a hidden product. 409 PRODUCT_INCOMPLETE with "missing" when something is not filled in yet, 409
     * PRODUCT_VERSION_CONFLICT when someone else changed it. Needs permission catalog.products.edit and the "All cities" scope.
     */
    public function __invoke(ProductVersionRequest $request, Product $product, ActivateProduct $activate, DescribeProducts $describe): ProductResource
    {
        return new ProductResource($describe->one($activate($product, $request->version())));
    }
}
