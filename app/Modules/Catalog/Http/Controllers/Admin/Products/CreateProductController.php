<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Products;

use App\Modules\Catalog\Application\Products\CreateProduct;
use App\Modules\Catalog\Application\Products\DescribeProducts;
use App\Modules\Catalog\Http\Requests\Admin\Products\CreateProductRequest;
use App\Modules\Catalog\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Products
 */
final class CreateProductController
{
    /**
     * Create a product.
     *
     * With its pack sizes, attributes and images, all or nothing. A draft needs only a name, category, sold_as and status;
     * an active one everything in "missing". 400 also names the products that already use a name, SKU or barcode
     * (duplicates). Needs permission catalog.products.create and the "All cities" scope.
     *
     * @status 201
     */
    public function __invoke(CreateProductRequest $request, CreateProduct $create, DescribeProducts $describe): JsonResponse
    {
        return (new ProductResource($describe->one($create($request->productData()))))
            ->response()
            ->setStatusCode(201);
    }
}
