<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Media\UpdateImageText;
use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductImage;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Support\Str;

/** Writes the pack sizes, answers and images of a product as the form sent them. Checked by ProductRules before. */
final class SaveProductParts
{
    private const MAX_ALT_TEXT = 125;

    public function __construct(
        private readonly MakeSku $sku,
        private readonly UpdateImageText $text,
    ) {}

    public function __invoke(Product $product, ProductData $data, ProductContext $context): void
    {
        $variants = $this->savePackSizes($product, $data->packSizes);
        $this->saveAnswers($product, null, $data->answers, $context->askedIn($product->category_id, AttributeOwner::Product));
        foreach ($data->packSizes as $index => $packSize) {
            $this->saveAnswers($product, $variants[$index]->id, $packSize->answers, $context->askedIn($product->category_id, AttributeOwner::PackSize));
        }
        $this->saveImages($product, $data->images, $variants);

        $product->load(['variants', 'answers', 'images.image']);
    }

    /**
     * @param  list<PackSizeData>  $packSizes
     * @return list<ProductVariant>
     */
    private function savePackSizes(Product $product, array $packSizes): array
    {
        $saved = $product->variants()->get()->keyBy('id');
        // Two sizes may swap their barcodes, and the index checks after every row.
        $product->variants()->update(['barcode' => null]);

        $rows = [];
        foreach ($packSizes as $index => $packSize) {
            $row = $saved->get($packSize->id ?? '') ?? new ProductVariant(['product_id' => $product->id]);
            $row->sku ??= $packSize->sku ?? $this->sku->for($product, $packSizes);
            $row->fill([
                'position' => $index + 1,
                'size' => $packSize->size,
                'unit' => $packSize->unit,
                'mrp_paise' => $packSize->mrpPaise,
                'status' => $packSize->status,
            ])->save();
            if ($packSize->barcode !== null) {
                ProductVariant::query()->whereKey($row->id)->update(['barcode' => $packSize->barcode]);
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Answers to attributes that are not asked here at the moment (hidden, or another category) stay as they are, so
     * nothing is lost when they are asked again.
     *
     * @param  list<AnswerData>  $answers
     * @param  list<Attribute>  $asked
     */
    private function saveAnswers(Product $product, ?string $variantId, array $answers, array $asked): void
    {
        $values = array_column(array_map(fn (AnswerData $answer): array => [$answer->attributeId, $answer->value], $answers), 1, 0);
        $saved = $product->answers()->where('variant_id', $variantId)->get()->keyBy('attribute_id');

        foreach ($asked as $attribute) {
            $value = $values[$attribute->id] ?? null;
            $row = $saved->get($attribute->id);

            if ($value === null) {
                $row?->delete();

                continue;
            }

            $row ??= new ProductAnswer(['product_id' => $product->id, 'variant_id' => $variantId, 'attribute_id' => $attribute->id]);
            $row->fill([match ($attribute->type) {
                AttributeType::Choice => 'value_id',
                AttributeType::Number, AttributeType::Measure => 'number',
                AttributeType::Boolean => 'boolean',
                AttributeType::Text => 'text',
            } => $value])->save();
        }
    }

    /**
     * @param  list<ProductImageData>  $images
     * @param  list<ProductVariant>  $variants
     */
    private function saveImages(Product $product, array $images, array $variants): void
    {
        $product->images()->delete();
        $library = Image::query()->findMany(array_map(fn (ProductImageData $row): string => $row->imageId, $images))->keyBy('id');

        foreach ($images as $index => $row) {
            $variant = $row->packSizeIndex === null ? null : $variants[$row->packSizeIndex];
            ProductImage::query()->create([
                'product_id' => $product->id,
                'image_id' => $row->imageId,
                'variant_id' => $variant?->id,
                'position' => $index + 1,
            ]);

            /** @var Image $image */
            $image = $library->get($row->imageId);
            $altText = $row->altText ?? $image->alt_text ?? Str::limit($product->name.($variant === null ? '' : ', '.$variant->label()), self::MAX_ALT_TEXT, '');
            if ($altText !== $image->alt_text) {
                ($this->text)($image, $altText, null);
            }
        }
    }
}
