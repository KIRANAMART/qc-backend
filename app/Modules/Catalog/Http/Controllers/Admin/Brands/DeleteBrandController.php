<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Brands;

use App\Modules\Catalog\Application\Brands\DeleteBrand;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Illuminate\Http\Response;

/**
 * @tags Brands
 */
final class DeleteBrandController
{
    /**
     * Delete a brand.
     *
     * 409 BRAND_IN_USE (with the number) while products use it.
     * Needs permission catalog.brands.delete and the "All cities" scope.
     */
    public function __invoke(CatalogChangeRequest $request, Brand $brand, DeleteBrand $delete): Response
    {
        $delete($brand);

        return response()->noContent();
    }
}
