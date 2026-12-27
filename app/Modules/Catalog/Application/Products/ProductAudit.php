<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Shared\CatalogAudit;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductImage;
use App\Modules\Catalog\Domain\Models\ProductVariant;

final class ProductAudit
{
    public function __construct(private readonly CatalogAudit $audit) {}

    /** @return array<string, mixed> the audited fields as readable values */
    public static function snapshot(Product $product, ProductContext $context): array
    {
        $product->load(['brand', 'taxClass', 'variants', 'answers', 'images.image']);
        $category = $context->tree->find($product->category_id);
        $sizes = $product->variants->mapWithKeys(fn (ProductVariant $variant): array => [$variant->id => $variant->label()])->all();

        return [
            'name' => $product->name,
            'brand' => $product->unbranded ? 'No brand' : $product->brand?->name,
            'category' => $category === null ? null : implode(' / ', array_map(fn (Category $step): string => $step->name, $context->tree->path($category))),
            'tax_class' => $product->taxClass?->name,
            'description' => $product->description,
            'sold_as' => $product->sold_as->value,
            'status' => $product->status->value,
            'no_prescription_needed' => $product->no_prescription_at !== null,
            'label_role' => $product->label_role?->value,
            'label_maker' => $product->label_maker,
            'label_care' => $product->label_care,
            'label_importer' => $product->label_importer,
            'label_fssai' => $product->label_fssai,
            'label_ingredients' => $product->label_ingredients,
            'label_nutrition' => $product->label_nutrition,
            'pack_sizes' => $product->variants->map(self::packSize(...))->values()->all(),
            'attributes' => self::answers($product, $context, $sizes),
            'images' => $product->images->map(fn (ProductImage $link): string => $link->image->file_name
                .($link->variant_id === null ? '' : " ({$sizes[$link->variant_id]})"))->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, Product $product, array $before = [], array $after = []): void
    {
        $this->audit->record($action, 'product', $product->id, $before, $after);
    }

    /** "500 ml, MRP 28.00, SKU PR-000482-1, barcode 8901262010016" */
    private static function packSize(ProductVariant $variant): string
    {
        return implode(', ', array_filter([
            $variant->label(),
            $variant->mrp_paise === null ? null : 'MRP '.number_format($variant->mrp_paise / 100, 2, '.', ''),
            "SKU {$variant->sku}",
            $variant->barcode === null ? null : "barcode {$variant->barcode}",
            $variant->status === CatalogStatus::Hidden ? 'hidden' : null,
        ]));
    }

    /**
     * @param  array<string, string>  $sizes  pack size id => label
     * @return list<string> "Storage: Chilled", "Flavour (200 ml): Mango"
     */
    private static function answers(Product $product, ProductContext $context, array $sizes): array
    {
        $lines = [];
        foreach ($context->attributes as $attribute) {
            foreach ($product->variants->pluck('id')->prepend(null) as $variantId) {
                $answer = $product->answers->first(fn (ProductAnswer $answer): bool => $answer->attribute_id === $attribute->id && $answer->variant_id === $variantId);
                if ($answer !== null) {
                    $lines[] = $attribute->name.($variantId === null ? '' : " ({$sizes[$variantId]})").': '.$attribute->describe($answer);
                }
            }
        }

        return $lines;
    }
}
