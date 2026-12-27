<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\TaxClasses;

use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Models\TaxClass;

/** DELETE /admin/v1/catalog/tax-classes/{id}: only without products, and only softly. */
final class DeleteTaxClass
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly CountsProducts $products,
        private readonly SaveRecord $record,
        private readonly TaxClassAudit $audit,
    ) {}

    public function __invoke(TaxClass $taxClass): void
    {
        $this->transaction->run(function () use ($taxClass): void {
            $taxClass = TaxClass::query()->findOrFail($taxClass->id);
            $products = $this->products->forTaxClasses([$taxClass->id])[$taxClass->id] ?? 0;

            if ($products > 0) {
                throw CatalogException::inUse('tax class', $taxClass->name, $products);
            }

            $this->record->delete($taxClass);
            $this->audit->record('tax_class.deleted', $taxClass, before: TaxClassAudit::snapshot($taxClass));
        });
    }
}
