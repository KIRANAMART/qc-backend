<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\ImageStatus;
use App\Modules\Catalog\Domain\Enums\LabelRole;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductImage;
use App\Modules\Catalog\Domain\Models\ProductVariant;

/** The only place with the rules of "Needed for Active" (CAT-W2). Works on a saved product with its parts. */
final class ProductGaps
{
    /** @return list<ProductGap> in the order of the form; empty = ready to sell */
    public function of(Product $product, ProductContext $context): array
    {
        return [
            ...$this->basics($product, $context),
            ...$this->packSizes($product, $context),
            ...$this->images($product),
            ...$this->attributes($product, $context),
            ...($product->tax_class_id === null ? [new ProductGap('tax_class_id', 'Pick a tax class.')] : []),
            ...($product->sold_as === SoldAs::Packed ? $this->label($product, $context) : []),
        ];
    }

    /** @return list<ProductGap> */
    private function basics(Product $product, ProductContext $context): array
    {
        $gaps = [];
        if ($product->brand_id === null && ! $product->unbranded) {
            $gaps[] = new ProductGap('brand_id', 'Pick a brand, or "No brand".');
        }
        if ($context->isMedicine($product->category_id) && $product->no_prescription_at === null) {
            $gaps[] = new ProductGap('no_prescription_needed', 'A pharmacist must confirm that no prescription is needed.');
        }

        return $gaps;
    }

    /** @return list<ProductGap> */
    private function packSizes(Product $product, ProductContext $context): array
    {
        $asked = $this->required($context->askedIn($product->category_id, AttributeOwner::PackSize));
        $gaps = [];
        $active = 0;

        foreach ($product->variants->values() as $index => $variant) {
            /** @var ProductVariant $variant */
            if ($variant->status !== CatalogStatus::Active) {
                continue;
            }
            $active++;
            if ($variant->mrp_paise === null) {
                $gaps[] = new ProductGap("pack_sizes.{$index}.mrp_paise", $product->sold_as === SoldAs::Loose ? 'Enter the highest price.' : 'Enter the MRP.');
            }
            foreach ($asked as $attribute) {
                if (! $this->answered($product, $attribute, $variant->id)) {
                    $gaps[] = new ProductGap("pack_sizes.{$index}.attributes.{$attribute->code}", "Fill in {$attribute->name}.");
                }
            }
        }

        return $active === 0 ? [new ProductGap('pack_sizes', 'Add at least one active pack size.')] : $gaps;
    }

    /** @return list<ProductGap> */
    private function images(Product $product): array
    {
        if ($product->images->isEmpty()) {
            return [new ProductGap('images', 'Add at least one image.')];
        }

        $gaps = [];
        foreach ($product->images->values() as $index => $link) {
            /** @var ProductImage $link */
            if ($link->image->status === ImageStatus::Failed && $link->image->rendered_revision === null) {
                $gaps[] = new ProductGap("images.{$index}.image_id", "{$link->image->file_name} could not be read. Replace or remove it.");
            }
        }

        return $gaps;
    }

    /** @return list<ProductGap> */
    private function attributes(Product $product, ProductContext $context): array
    {
        $gaps = [];
        foreach ($this->required($context->askedIn($product->category_id, AttributeOwner::Product)) as $attribute) {
            if (! $this->answered($product, $attribute, null)) {
                $gaps[] = new ProductGap("attributes.{$attribute->code}", "Fill in {$attribute->name}.");
            }
        }

        return $gaps;
    }

    /** @return list<ProductGap> */
    private function label(Product $product, ProductContext $context): array
    {
        $food = $context->isFood($product->category_id);
        $needed = [
            'maker' => [true, 'Enter the name and address on the label.'],
            'care' => [true, 'Enter the customer care contact on the label.'],
            'importer' => [$product->label_role !== LabelRole::Importer && $this->isImported($product, $context), 'Imported goods need the name and address of the importer.'],
            'fssai' => [$food, 'Food needs the FSSAI licence number on the label.'],
            'ingredients' => [$food, 'Enter the ingredients and allergens on the label.'],
        ];

        $gaps = [];
        foreach ($needed as $field => [$isNeeded, $message]) {
            if ($isNeeded && $product->getAttribute("label_{$field}") === null) {
                $gaps[] = new ProductGap("label.{$field}", $message);
            }
        }

        return $gaps;
    }

    private function isImported(Product $product, ProductContext $context): bool
    {
        $origin = $context->attributes->firstWhere('code', 'country_of_origin');
        $answer = $origin === null ? null : $this->answer($product, $origin, null)?->value_id;

        return $answer !== null && $origin->values->firstWhere('id', $answer)?->code !== 'in';
    }

    /**
     * @param  list<Attribute>  $attributes
     * @return list<Attribute>
     */
    private function required(array $attributes): array
    {
        return array_values(array_filter($attributes, fn (Attribute $attribute): bool => $attribute->required));
    }

    private function answered(Product $product, Attribute $attribute, ?string $variantId): bool
    {
        return $this->answer($product, $attribute, $variantId) !== null;
    }

    private function answer(Product $product, Attribute $attribute, ?string $variantId): ?ProductAnswer
    {
        return $product->answers->first(fn (ProductAnswer $answer): bool => $answer->attribute_id === $attribute->id && $answer->variant_id === $variantId);
    }
}
