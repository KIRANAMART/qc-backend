<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\TaxClasses;

use App\Modules\Catalog\Application\TaxClasses\DescribeTaxClasses;
use App\Modules\Catalog\Domain\Models\TaxClass;
use App\Modules\Catalog\Http\Resources\TaxClassResource;

/**
 * @tags Tax classes
 */
final class ShowTaxClassController
{
    /**
     * Show a tax class.
     *
     * Needs permission catalog.tax.view.
     */
    public function __invoke(TaxClass $tax_class, DescribeTaxClasses $describe): TaxClassResource
    {
        return new TaxClassResource($describe->one($tax_class));
    }
}
