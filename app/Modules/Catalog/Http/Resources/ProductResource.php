<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\Products\ProductGap;
use App\Modules\Catalog\Application\Products\ProductView;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductImage;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A master product as staff see it on its page and in the edit form.
 *
 * @property ProductView $resource
 */
final class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $product = $this->resource->product;

        return [
            'id' => $product->id,
            /** @var string PR-000482. Works in the address too. */
            'number' => $product->displayNumber(),
            'name' => $product->name,
            /** @var array{id: string, name: string}|null */
            'brand' => $product->brand === null ? null : ['id' => $product->brand->id, 'name' => $product->brand->name],
            /** @var bool "No brand" was picked. */
            'unbranded' => $product->unbranded,
            /** @var array{id: string, path: list<string>, food: bool, medicine: bool} path: names from the main category down. */
            'category' => [
                'id' => $product->category_id,
                'path' => array_map(fn (Category $step): string => $step->name, $this->resource->path),
                'food' => $this->resource->food,
                'medicine' => $this->resource->medicine,
            ],
            /** @var array{id: string, name: string, hsn_code: string, gst_rate: float}|null */
            'tax_class' => $product->taxClass === null ? null : [
                'id' => $product->taxClass->id,
                'name' => $product->taxClass->name,
                'hsn_code' => $product->taxClass->hsn_code,
                'gst_rate' => $product->taxClass->gst_rate,
            ],
            'description' => $product->description,
            'sold_as' => $product->sold_as,
            'status' => $product->status,
            'status_changed_at' => $product->status_changed_at->toIso8601String(),
            'status_changed_by' => $product->status_changed_by_name,
            // Why customers don't see it: the first reason that fits. Null = they can.
            'hidden_because' => $this->resource->hiddenBecause,
            /** @var bool Medicines only: a pharmacist confirmed it. */
            'no_prescription_needed' => $product->no_prescription_at !== null,
            'no_prescription_at' => $product->no_prescription_at?->toIso8601String(),
            'no_prescription_by' => $product->no_prescription_by_name,
            // As printed on the pack; all null for loose items.
            'label' => [
                'role' => $product->label_role,
                'maker' => $product->label_maker,
                'care' => $product->label_care,
                'importer' => $product->label_importer,
                'fssai' => $product->label_fssai,
                'ingredients' => $product->label_ingredients,
                'nutrition' => $product->label_nutrition,
            ],
            /** @var list<array{id: string, label: string, size: float, unit: 'g'|'kg'|'ml'|'l'|'piece'|'pack', mrp_paise: int|null, sku: string, barcode: string|null, status: 'active'|'hidden', attributes: list<array{attribute_id: string, code: string, name: string, value: string|float|bool, display: string}>}> In shop order. */
            'pack_sizes' => $product->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'label' => $variant->label(),
                'size' => $variant->size,
                'unit' => $variant->unit->value,
                'mrp_paise' => $variant->mrp_paise,
                'sku' => $variant->sku,
                'barcode' => $variant->barcode,
                'status' => $variant->status->value,
                'attributes' => $this->answers($variant->id),
            ])->values()->all(),
            /** @var list<array{attribute_id: string, code: string, name: string, value: string|float|bool, display: string}> Answers for the whole product. value: id of a choice, number, yes/no or text; display: as people read it. */
            'attributes' => $this->answers(null),
            /** @var list<array{image: ImageSummaryResource, pack_size_id: string|null}> The first one is the main image. pack_size_id null = shown for all sizes. */
            'images' => $product->images->map(fn (ProductImage $link): array => [
                'image' => new ImageSummaryResource($this->resource->images[$link->image_id]),
                'pack_size_id' => $link->variant_id,
            ])->values()->all(),
            /** @var list<array{field: string, message: string}> What is still needed to be active. */
            'missing' => array_map(fn (ProductGap $gap): array => $gap->toArray(), $this->resource->missing),
            /** @var int Send it back when you change the product. */
            'version' => $product->version,
            'created_by' => $product->created_by_name,
            'updated_by' => $product->updated_by_name,
            'created_at' => $product->created_at->toIso8601String(),
            'updated_at' => $product->updated_at->toIso8601String(),
        ];
    }

    /** @return list<array{attribute_id: string, code: string, name: string, value: string|float|bool, display: string}> */
    private function answers(?string $variantId): array
    {
        $rows = [];
        foreach ($this->resource->asked as $attribute) {
            $answer = $this->resource->product->answers->first(fn (ProductAnswer $answer): bool => $answer->attribute_id === $attribute->id && $answer->variant_id === $variantId);
            $value = $answer?->value();
            if ($answer !== null && $value !== null) {
                $rows[] = [
                    'attribute_id' => $attribute->id,
                    'code' => $attribute->code,
                    'name' => $attribute->name,
                    'value' => $value,
                    'display' => $attribute->describe($answer),
                ];
            }
        }

        return $rows;
    }
}
