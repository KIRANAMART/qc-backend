<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductImage;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;

/** The product a form would give, in memory only, to ask ProductGaps what is missing before anything is saved. */
final class PreviewProduct
{
    public static function of(ProductData $data, ProductContext $context): Product
    {
        $product = new Product;
        $product->forceFill([
            'name' => $data->name,
            'brand_id' => $data->brandId,
            'unbranded' => $data->unbranded,
            'category_id' => $data->categoryId,
            'tax_class_id' => $data->taxClassId,
            'description' => $data->description,
            'sold_as' => $data->soldAs,
            'status' => $data->status,
            'no_prescription_at' => $data->noPrescriptionNeeded ? now() : null,
            ...$data->label->columns(),
        ]);

        $answers = self::answers($data->answers, null, $context, $data->categoryId, AttributeOwner::Product);
        $variants = [];
        foreach ($data->packSizes as $index => $packSize) {
            $variants[] = (new ProductVariant)->forceFill([
                'id' => "preview-{$index}", 'size' => $packSize->size, 'unit' => $packSize->unit, 'mrp_paise' => $packSize->mrpPaise, 'status' => $packSize->status,
            ]);
            array_push($answers, ...self::answers($packSize->answers, "preview-{$index}", $context, $data->categoryId, AttributeOwner::PackSize));
        }

        $library = Image::query()->findMany(array_map(fn (ProductImageData $row): string => $row->imageId, $data->images))->keyBy('id');
        $images = [];
        foreach ($data->images as $row) {
            if ($library->has($row->imageId)) {
                $images[] = (new ProductImage)->forceFill(['image_id' => $row->imageId])->setRelation('image', $library->get($row->imageId));
            }
        }

        return $product
            ->setRelation('variants', new Collection($variants))
            ->setRelation('answers', new Collection($answers))
            ->setRelation('images', new Collection($images));
    }

    /**
     * @param  list<AnswerData>  $answers
     * @return list<ProductAnswer>
     */
    private static function answers(array $answers, ?string $variantId, ProductContext $context, string $categoryId, AttributeOwner $owner): array
    {
        $types = array_column(array_map(fn ($attribute): array => [$attribute->id, $attribute->type], $context->askedIn($categoryId, $owner)), 1, 0);
        $rows = [];
        foreach ($answers as $answer) {
            if ($answer->value !== null && isset($types[$answer->attributeId])) {
                $rows[] = (new ProductAnswer)->forceFill([
                    'attribute_id' => $answer->attributeId,
                    'variant_id' => $variantId,
                    $types[$answer->attributeId] === AttributeType::Choice ? 'value_id' : 'text' => $answer->value,
                ]);
            }
        }

        return $rows;
    }
}
