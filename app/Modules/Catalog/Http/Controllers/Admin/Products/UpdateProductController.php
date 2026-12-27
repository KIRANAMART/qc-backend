<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Products;

use App\Modules\Catalog\Application\Products\DescribeProducts;
use App\Modules\Catalog\Application\Products\UpdateProduct;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Http\Requests\Admin\Products\UpdateProductRequest;
use App\Modules\Catalog\Http\Resources\ProductResource;

/**
 * @tags Products
 */
final class UpdateProductController
{
    /**
     * Update a product.
     *
     * The whole edit form, all or nothing: every field must be sent. 409 PRODUCT_VERSION_CONFLICT when someone else changed
     * it since you loaded it. Needs permission catalog.products.edit and the "All cities" scope.
     */
    public function __invoke(UpdateProductRequest $request, Product $product, UpdateProduct $update, DescribeProducts $describe): ProductResource
    {
        return new ProductResource($describe->one($update($product, $request->productData(), $request->version())));
    }
}
