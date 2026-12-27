<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Attributes;

use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Models\Attribute;

/** PATCH /admin/v1/catalog/attributes/{id}: your own attributes only; type and owner never change. */
final class UpdateAttribute
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly AttributeRules $rules,
        private readonly SaveAttributeParts $parts,
        private readonly SaveRecord $record,
        private readonly AttributeAudit $audit,
    ) {}

    /** @param  int  $version  the version the editor loaded */
    public function __invoke(Attribute $attribute, AttributeData $data, int $version): Attribute
    {
        return $this->transaction->run(function () use ($attribute, $data, $version): Attribute {
            $attribute = Attribute::query()->findOrFail($attribute->id);

            if ($attribute->version !== $version) {
                throw CatalogException::changedByOthers('attribute', $attribute);
            }

            $this->rules->check($data, $attribute);

            $before = AttributeAudit::snapshot($attribute);
            $attribute->fill($data->toArray());
            ($this->parts)($attribute, $data);
            $after = AttributeAudit::snapshot($attribute);

            if ($after !== $before) {
                $this->record->save($attribute);
                $this->audit->record('attribute.updated', $attribute, $before, $after);
            }

            return $attribute;
        });
    }
}
