<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Products;

use App\Modules\Catalog\Application\Products\ListProducts;
use App\Modules\Catalog\Http\Requests\Admin\Products\ListProductsRequest;
use App\Modules\Catalog\Http\Resources\ProductListItemResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Products
 */
final class ListProductsController
{
    /**
     * List products.
     *
     * Search by name, brand, number, SKU or barcode; filter by category (with everything below), brand, status, tax class
     * or attribute; sort by name (default) or last change; 20 per page (max 100). Needs permission catalog.products.view.
     */
    public function __invoke(ListProductsRequest $request, ListProducts $list): AnonymousResourceCollection
    {
        return ProductListItemResource::collection($list($request->filters()));
    }
}
