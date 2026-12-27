<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Attributes;

use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\AttributeValue;

/** Writes the values and the main categories of an attribute as the form sent them. */
final class SaveAttributeParts
{
    public function __construct(private readonly CountsProducts $products) {}

    public function __invoke(Attribute $attribute, AttributeData $data): void
    {
        $attribute->categories()->sync($data->categoryIds);

        $saved = $attribute->values()->get()->keyBy('id');
        $this->remove($attribute, $saved->except(array_filter(array_column($data->values, 'id')))->values()->all());

        foreach ($data->values as $index => $value) {
            $row = $saved->get($value['id'] ?? '') ?? new AttributeValue(['attribute_id' => $attribute->id]);
            $row->fill(['label' => $value['label'], 'position' => $index + 1])->save();
        }
    }

    /**
     * A value that products use can be renamed, not removed.
     *
     * @param  list<AttributeValue>  $values
     */
    private function remove(Attribute $attribute, array $values): void
    {
        $ids = array_map(fn (AttributeValue $value): string => $value->id, $values);
        $products = $this->products->forAttributeValues($ids);
        $used = array_filter($values, fn (AttributeValue $value): bool => ($products[$value->id] ?? 0) > 0);

        if ($used !== []) {
            throw CatalogException::attributeValuesInUse(array_values(array_map(fn (AttributeValue $value): string => $value->label, $used)));
        }

        $attribute->values()->whereKey($ids)->delete();
    }
}
