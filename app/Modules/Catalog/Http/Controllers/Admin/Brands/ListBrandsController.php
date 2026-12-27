<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Brands;

use App\Modules\Catalog\Application\Brands\ListBrands;
use App\Modules\Catalog\Http\Requests\Admin\Brands\ListBrandsRequest;
use App\Modules\Catalog\Http\Resources\BrandResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Brands
 */
final class ListBrandsController
{
    /**
     * List brands.
     *
     * Search by name; filter by status and registered; sort by name (default), number of products or last change; 20 per page (max 100).
     * Needs permission catalog.brands.view.
     */
    public function __invoke(ListBrandsRequest $request, ListBrands $list): AnonymousResourceCollection
    {
        return BrandResource::collection($list($request->filters()));
    }
}
