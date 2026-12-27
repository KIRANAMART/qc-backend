<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\TaxClasses;

use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Models\TaxClass;

/**
 * PATCH /admin/v1/catalog/tax-classes/{id}. A new rate counts for new orders at once; order lines keep the code
 * and rate they were sold with.
 */
final class UpdateTaxClass
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly UniqueTaxClass $unique,
        private readonly CountsProducts $products,
        private readonly SaveRecord $record,
        private readonly TaxClassAudit $audit,
    ) {}

    /** @param  int  $version  the version the editor loaded */
    public function __invoke(TaxClass $taxClass, TaxClassData $data, int $version): TaxClass
    {
        return $this->transaction->run(function () use ($taxClass, $data, $version): TaxClass {
            $taxClass = TaxClass::query()->findOrFail($taxClass->id);

            if ($taxClass->version !== $version) {
                throw CatalogException::changedByOthers('tax class', $taxClass);
            }

            $this->unique->check($data, $taxClass->id);

            $before = TaxClassAudit::snapshot($taxClass);
            $taxClass->fill($data->toArray());
            $after = TaxClassAudit::snapshot($taxClass);

            if ($after === $before) {
                return $taxClass;
            }

            $this->record->save($taxClass);

            if ($after['gst_rate'] !== $before['gst_rate'] || $after['hsn_code'] !== $before['hsn_code']) {
                // How far the tax change reached, for whoever reads the history later.
                $after['products_affected'] = $this->products->forTaxClasses([$taxClass->id])[$taxClass->id] ?? 0;
            }
            $this->audit->record('tax_class.updated', $taxClass, $before, $after);

            return $taxClass;
        });
    }
}
