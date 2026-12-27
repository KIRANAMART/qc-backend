<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

use App\Modules\Catalog\Application\Products\ProductContext;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductImage;
use App\Modules\Catalog\Domain\Models\ProductVariant;

/**
 * A saved product as cells of a file. The export writes them, and the import compares with them: a cell that says the
 * same changes nothing, so an exported file can be imported as it is.
 */
final class ProductCells
{
    public const NO_BRAND = 'No brand';

    /**
     * Needs brand, taxClass, answers and images.image loaded.
     *
     * @return array<string, string> column => cell
     */
    public static function ofProduct(Product $product, ProductContext $context, ProductColumns $columns): array
    {
        $category = $context->tree->find($product->category_id);
        $cells = [
            'product_number' => $product->displayNumber(),
            'name' => $product->name,
            'brand' => $product->unbranded ? self::NO_BRAND : (string) $product->brand?->name,
            'category' => $category === null ? '' : implode(' > ', array_map(fn (Category $step): string => $step->name, $context->tree->path($category))),
            'sold_as' => $product->sold_as->value,
            'status' => $product->status->value,
            'tax_class' => (string) $product->taxClass?->name,
            'description' => (string) $product->description,
            'image_files' => $product->images->map(fn (ProductImage $link): string => $link->image->file_name)->implode('; '),
        ];
        foreach (ProductColumns::LABEL as $field => $column) {
            $value = $product->getAttribute("label_{$field}");
            $cells[$column] = $value instanceof \BackedEnum ? (string) $value->value : (string) $value;
        }

        return [...$cells, ...self::answers($product, null, $context, $columns)];
    }

    /** @return array<string, string> column => cell */
    public static function ofPackSize(Product $product, ProductVariant $variant, ProductContext $context, ProductColumns $columns): array
    {
        return [
            'size' => (string) $variant->size,
            'unit' => $variant->unit->value,
            'mrp' => $variant->mrp_paise === null ? '' : number_format($variant->mrp_paise / 100, 2, '.', ''),
            'sku' => $variant->sku,
            'barcode' => (string) $variant->barcode,
            'size_status' => $variant->status->value,
            ...self::answers($product, $variant->id, $context, $columns),
        ];
    }

    /** @return array<string, string> */
    private static function answers(Product $product, ?string $variantId, ProductContext $context, ProductColumns $columns): array
    {
        $asked = array_column($context->askedIn($product->category_id), 'id');
        $cells = [];
        foreach ($columns->attributes as $column => $attribute) {
            if ($columns->isOfPackSize($column) !== ($variantId !== null)) {
                continue;
            }
            // An answer from an earlier category is kept, but it is not part of the product now.
            $answer = in_array($attribute->id, $asked, true)
                ? $product->answers->first(fn (ProductAnswer $answer): bool => $answer->attribute_id === $attribute->id && $answer->variant_id === $variantId)
                : null;
            $cells[$column] = match (true) {
                $answer === null => '',
                $answer->number !== null => (string) $answer->number,
                default => $attribute->describe($answer),
            };
        }

        return $cells;
    }
}
