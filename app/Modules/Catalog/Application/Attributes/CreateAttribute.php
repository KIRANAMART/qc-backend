<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Attributes;

use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Models\Attribute;

/** POST /admin/v1/catalog/attributes */
final class CreateAttribute
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly AttributeRules $rules,
        private readonly AttributeCode $code,
        private readonly SaveAttributeParts $parts,
        private readonly SaveRecord $record,
        private readonly AttributeAudit $audit,
    ) {}

    public function __invoke(AttributeData $data): Attribute
    {
        return $this->transaction->run(function () use ($data): Attribute {
            $max = (int) config('catalog.max_own_attributes');
            if (Attribute::query()->where('built_in', false)->count() >= $max) {
                throw CatalogException::tooManyAttributes($max);
            }

            $this->rules->check($data);

            $attribute = new Attribute($data->toArray());
            $attribute->built_in = false;
            $attribute->code = $this->code->for($data->name);
            $this->record->save($attribute);
            ($this->parts)($attribute, $data);

            $this->audit->record('attribute.created', $attribute, after: AttributeAudit::snapshot($attribute));

            return $attribute;
        });
    }
}
