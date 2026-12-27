<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\TaxClasses;

use App\Modules\Catalog\Application\TaxClasses\CreateTaxClass;
use App\Modules\Catalog\Application\TaxClasses\DescribeTaxClasses;
use App\Modules\Catalog\Http\Requests\Admin\TaxClasses\CreateTaxClassRequest;
use App\Modules\Catalog\Http\Resources\TaxClassResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Tax classes
 */
final class CreateTaxClassController
{
    /**
     * Create a tax class.
     *
     * The same HSN code can be there with different rates. Needs permission catalog.tax.create and the "All cities" scope.
     *
     * @status 201
     */
    public function __invoke(CreateTaxClassRequest $request, CreateTaxClass $create, DescribeTaxClasses $describe): JsonResponse
    {
        return (new TaxClassResource($describe->one($create($request->taxClassData()))))
            ->response()
            ->setStatusCode(201);
    }
}
