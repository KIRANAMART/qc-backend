<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Attributes;

use App\Modules\Catalog\Domain\Models\Attribute;

final readonly class AttributeView
{
    /**
     * @param  array<string, int>  $productsPerValue  value id => products
     * @param  int|null  $withoutAnswer  products that are asked for it but have no answer; null in lists
     */
    public function __construct(
        public Attribute $attribute,
        public int $products,
        public array $productsPerValue,
        public ?int $withoutAnswer = null,
    ) {}
}
