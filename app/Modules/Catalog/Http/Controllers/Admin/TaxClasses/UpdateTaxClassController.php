<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\TaxClasses;

use App\Modules\Catalog\Application\TaxClasses\DescribeTaxClasses;
use App\Modules\Catalog\Application\TaxClasses\UpdateTaxClass;
use App\Modules\Catalog\Domain\Models\TaxClass;
use App\Modules\Catalog\Http\Requests\Admin\TaxClasses\UpdateTaxClassRequest;
use App\Modules\Catalog\Http\Resources\TaxClassResource;

/**
 * @tags Tax classes
 */
final class UpdateTaxClassController
{
    /**
     * Update a tax class.
     *
     * A new rate counts for new orders at once. 409 TAX_CLASS_VERSION_CONFLICT when someone else changed it since you
     * loaded it. Needs permission catalog.tax.edit and the "All cities" scope.
     */
    public function __invoke(UpdateTaxClassRequest $request, TaxClass $tax_class, UpdateTaxClass $update, DescribeTaxClasses $describe): TaxClassResource
    {
        return new TaxClassResource($describe->one($update($tax_class, $request->taxClassData(), $request->version())));
    }
}
