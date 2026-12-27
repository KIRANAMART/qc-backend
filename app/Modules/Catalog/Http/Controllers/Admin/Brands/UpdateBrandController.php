<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Brands;

use App\Modules\Catalog\Application\Brands\DescribeBrands;
use App\Modules\Catalog\Application\Brands\UpdateBrand;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Http\Requests\Admin\Brands\UpdateBrandRequest;
use App\Modules\Catalog\Http\Resources\BrandResource;

/**
 * @tags Brands
 */
final class UpdateBrandController
{
    /**
     * Update a brand.
     *
     * All fields of the edit form. 409 BRAND_VERSION_CONFLICT when someone else changed it since you loaded it. Needs
     * permission catalog.brands.edit and the "All cities" scope.
     */
    public function __invoke(UpdateBrandRequest $request, Brand $brand, UpdateBrand $update, DescribeBrands $describe): BrandResource
    {
        return new BrandResource($describe->one($update($brand, $request->brandData(), $request->version())));
    }
}
