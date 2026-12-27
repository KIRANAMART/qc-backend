<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\Attributes\AttributeView;
use App\Modules\Catalog\Domain\Models\AttributeValue;
use App\Modules\Catalog\Domain\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An attribute as staff see it in Catalog > Attributes.
 *
 * @property AttributeView $resource
 */
final class AttributeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $attribute = $this->resource->attribute;

        return [
            'id' => $attribute->id,
            /** @var string Fixed key, made from the first name. */
            'code' => $attribute->code,
            'name' => $attribute->name,
            'type' => $attribute->type,
            'belongs_to' => $attribute->belongs_to,
            'used_in' => $attribute->used_in,
            /** @var list<array{id: string, name: string}> Main categories, only with used_in main_categories. */
            'categories' => $attribute->categories->map(fn (Category $category): array => ['id' => $category->id, 'name' => $category->name])->values()->all(),
            /** @var bool Built in attributes can only be looked at. */
            'built_in' => $attribute->built_in,
            'required' => $attribute->required,
            'status' => $attribute->status,
            /** @var string|null Unit of a number, e.g. days. */
            'unit' => $attribute->unit,
            'min_value' => $attribute->min_value,
            'max_value' => $attribute->max_value,
            /** @var list<array{id: string, code: string|null, label: string, products: int}> Values of a choice or units of a measure, in shop order. A value that products use can't be removed. */
            'values' => $attribute->values->map(fn (AttributeValue $value): array => [
                'id' => $value->id,
                'code' => $value->code,
                'label' => $value->label,
                'products' => $this->resource->productsPerValue[$value->id] ?? 0,
            ])->values()->all(),
            /** @var int Products with an answer, all statuses. */
            'products' => $this->resource->products,
            /** @var int|null Products that are asked for it but have no answer. Show it before it becomes required: they stay on sale, but the next save asks for it. Null in lists. */
            'products_without_answer' => $this->resource->withoutAnswer,
            /** @var int Send it back when you update the attribute. */
            'version' => $attribute->version,
            /** @var string|null Staff member of the last change. */
            'updated_by' => $attribute->updated_by_name,
            'created_at' => $attribute->created_at->toIso8601String(),
            'updated_at' => $attribute->updated_at->toIso8601String(),
        ];
    }
}
