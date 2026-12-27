<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\TaxClasses;

use App\Modules\Catalog\Application\TaxClasses\DeleteTaxClass;
use App\Modules\Catalog\Domain\Models\TaxClass;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Illuminate\Http\Response;

/**
 * @tags Tax classes
 */
final class DeleteTaxClassController
{
    /**
     * Delete a tax class.
     *
     * 409 TAX_CLASS_IN_USE (with the number) while products use it.
     * Needs permission catalog.tax.delete and the "All cities" scope.
     */
    public function __invoke(CatalogChangeRequest $request, TaxClass $tax_class, DeleteTaxClass $delete): Response
    {
        $delete($tax_class);

        return response()->noContent();
    }
}
