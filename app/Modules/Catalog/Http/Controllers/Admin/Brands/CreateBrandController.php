<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Brands;

use App\Modules\Catalog\Application\Brands\CreateBrand;
use App\Modules\Catalog\Application\Brands\DescribeBrands;
use App\Modules\Catalog\Http\Requests\Admin\Brands\CreateBrandRequest;
use App\Modules\Catalog\Http\Resources\BrandResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Brands
 */
final class CreateBrandController
{
    /**
     * Create a brand.
     *
     * Needs permission catalog.brands.create and the "All cities" scope.
     *
     * @status 201
     */
    public function __invoke(CreateBrandRequest $request, CreateBrand $create, DescribeBrands $describe): JsonResponse
    {
        return (new BrandResource($describe->one($create($request->brandData()))))
            ->response()
            ->setStatusCode(201);
    }
}
