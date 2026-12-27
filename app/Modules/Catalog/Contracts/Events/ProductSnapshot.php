<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Events;

/** What the product events carry: enough to know if a price, listing or search entry must follow. */
final readonly class ProductSnapshot
{
    /**
     * @param  'draft'|'active'|'hidden'  $status
     * @param  list<array{id: string, sku: string, mrp_paise: int|null, status: string}>  $packSizes
     */
    public function __construct(
        public string $productId,
        public string $number,
        public int $version,
        public string $status,
        public string $categoryId,
        public ?string $brandId,
        public ?string $taxClassId,
        public array $packSizes,
    ) {}

    /** @return array{product_id: string, number: string, version: int, status: string, category_id: string, brand_id: string|null, tax_class_id: string|null, pack_sizes: list<array{id: string, sku: string, mrp_paise: int|null, status: string}>} */
    public function toArray(): array
    {
        return [
            'product_id' => $this->productId,
            'number' => $this->number,
            'version' => $this->version,
            'status' => $this->status,
            'category_id' => $this->categoryId,
            'brand_id' => $this->brandId,
            'tax_class_id' => $this->taxClassId,
            'pack_sizes' => $this->packSizes,
        ];
    }
}
