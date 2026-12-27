<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Products;

use App\Modules\Catalog\Application\Products\DeleteProduct;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Illuminate\Http\Response;

/**
 * @tags Products
 */
final class DeleteProductController
{
    /**
     * Delete a draft.
     *
     * 409 PRODUCT_NOT_DRAFT for a product that was on sale: hide it instead.
     * Needs permission catalog.products.delete and the "All cities" scope.
     */
    public function __invoke(CatalogChangeRequest $request, Product $product, DeleteProduct $delete): Response
    {
        $delete($product);

        return response()->noContent();
    }
}
