<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Media\ImageSummary;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductAnswer;

/** A product with everything the product page and the edit form show. */
final readonly class ProductView
{
    /**
     * @param  list<Category>  $path
     * @param  list<Attribute>  $asked  attributes the form asks in this category
     * @param  list<ProductGap>  $missing
     * @param  array<string, ImageSummary>  $images  by image id
     */
    public function __construct(
        public Product $product,
        public array $path,
        public array $asked,
        public bool $food,
        public bool $medicine,
        public array $missing,
        public ?HiddenReason $hiddenBecause,
        public array $images,
    ) {}

    /**
     * Answers of one pack size; null = for the whole product.
     *
     * @return list<array{attribute_id: string, code: string, name: string, value: string|float|bool, display: string}>
     */
    public function answers(?string $variantId = null): array
    {
        $rows = [];
        foreach ($this->asked as $attribute) {
            $answer = $this->product->answers->first(fn (ProductAnswer $answer): bool => $answer->attribute_id === $attribute->id && $answer->variant_id === $variantId);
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
