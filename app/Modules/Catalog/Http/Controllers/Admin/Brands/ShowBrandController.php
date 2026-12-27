<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Brands;

use App\Modules\Catalog\Application\Brands\DescribeBrands;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Http\Resources\BrandResource;

/**
 * @tags Brands
 */
final class ShowBrandController
{
    /**
     * Show a brand.
     *
     * Needs permission catalog.brands.view.
     */
    public function __invoke(Brand $brand, DescribeBrands $describe): BrandResource
    {
        return new BrandResource($describe->one($brand));
    }
}
