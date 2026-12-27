<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\TaxClasses;

use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Models\TaxClass;

/** POST /admin/v1/catalog/tax-classes */
final class CreateTaxClass
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly UniqueTaxClass $unique,
        private readonly SaveRecord $record,
        private readonly TaxClassAudit $audit,
    ) {}

    public function __invoke(TaxClassData $data): TaxClass
    {
        return $this->transaction->run(function () use ($data): TaxClass {
            $this->unique->check($data);

            $taxClass = new TaxClass($data->toArray());
            $this->record->save($taxClass);
            $this->audit->record('tax_class.created', $taxClass, after: TaxClassAudit::snapshot($taxClass));

            return $taxClass;
        });
    }
}
