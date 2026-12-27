<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductImage;
use App\Modules\Catalog\Domain\Models\ProductVariant;

/** A saved product as the form would send it back unchanged, for changes that don't come from the form. */
final class SavedProductData
{
    public static function of(Product $product, ProductContext $context): ProductData
    {
        $product->loadMissing(['variants', 'answers', 'images']);
        $places = $product->variants->pluck('id')->flip();

        return new ProductData(
            name: $product->name,
            brandId: $product->brand_id,
            unbranded: $product->unbranded,
            categoryId: $product->category_id,
            taxClassId: $product->tax_class_id,
            description: $product->description,
            soldAs: $product->sold_as,
            status: $product->status,
            noPrescriptionNeeded: $product->no_prescription_at !== null,
            label: new LabelData($product->label_role, $product->label_maker, $product->label_care, $product->label_importer,
                $product->label_fssai, $product->label_ingredients, $product->label_nutrition),
            packSizes: array_values($product->variants->map(fn (ProductVariant $variant): PackSizeData => new PackSizeData(
                id: $variant->id,
                size: $variant->size,
                unit: $variant->unit,
                mrpPaise: $variant->mrp_paise,
                sku: $variant->sku,
                barcode: $variant->barcode,
                status: $variant->status,
                answers: self::answers($product, $variant->id, $context->askedIn($product->category_id, AttributeOwner::PackSize)),
            ))->all()),
            answers: self::answers($product, null, $context->askedIn($product->category_id, AttributeOwner::Product)),
            images: array_values($product->images->map(fn (ProductImage $link): ProductImageData => new ProductImageData(
                $link->image_id, $link->variant_id === null ? null : (int) $places->get($link->variant_id), null,
            ))->all()),
        );
    }

    /**
     * @param  list<Attribute>  $asked
     * @return list<AnswerData>
     */
    private static function answers(Product $product, ?string $variantId, array $asked): array
    {
        $rows = [];
        foreach ($asked as $attribute) {
            $value = $product->answers->first(fn (ProductAnswer $answer): bool => $answer->attribute_id === $attribute->id && $answer->variant_id === $variantId)?->value();
            if ($value !== null) {
                // Whole numbers come back from the database as 2.0.
                $rows[] = new AnswerData($attribute->id, is_float($value) && floor($value) === $value ? (int) $value : $value);
            }
        }

        return $rows;
    }
}
