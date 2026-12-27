<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Attributes;

use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Models\Attribute;

/** DELETE /admin/v1/catalog/attributes/{id}: only your own, without products, and only softly. */
final class DeleteAttribute
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly CountsProducts $products,
        private readonly SaveRecord $record,
        private readonly AttributeAudit $audit,
    ) {}

    public function __invoke(Attribute $attribute): void
    {
        $this->transaction->run(function () use ($attribute): void {
            $attribute = Attribute::query()->findOrFail($attribute->id);

            if ($attribute->built_in) {
                throw CatalogException::attributeBuiltIn($attribute->name);
            }

            $products = $this->products->forAttributes([$attribute->id])[$attribute->id] ?? 0;
            if ($products > 0) {
                throw CatalogException::inUse('attribute', $attribute->name, $products);
            }

            $before = AttributeAudit::snapshot($attribute);
            // Its main categories are free to be moved or deleted again.
            $attribute->categories()->detach();
            $this->record->delete($attribute);
            $this->audit->record('attribute.deleted', $attribute, before: $before);
        });
    }
}
