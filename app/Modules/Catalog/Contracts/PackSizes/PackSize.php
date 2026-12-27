<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\PackSizes;

/** A pack size with what other modules need to price or count it. */
final readonly class PackSize
{
    /**
     * @param  string  $productNumber  PR-000482
     * @param  string  $sizeLabel  "500 ml"
     * @param  string|null  $detail  what else tells it apart, e.g. "Kesar"
     * @param  list<string>  $categoryIds  the closest category first, the main category last
     * @param  int|null  $mrpPaise  including GST, null only for a draft; nobody may sell above it
     * @param  'up_to_mrp'|'mrp_only'|'max_discount'  $priceRule  of the brand
     * @param  int|null  $maxDiscountPercent  only with max_discount
     * @param  bool  $loose  sold by weight, so the MRP is the highest price we allow
     * @param  bool  $active  the product and this size are Active
     */
    public function __construct(
        public string $id,
        public string $productId,
        public string $productNumber,
        public string $productName,
        public string $sizeLabel,
        public ?string $detail,
        public string $sku,
        public ?string $barcode,
        public ?string $brandId,
        public ?string $brandName,
        public array $categoryIds,
        public ?int $mrpPaise,
        public string $priceRule,
        public ?int $maxDiscountPercent,
        public bool $loose,
        public bool $active,
    ) {}

    /** "Toned milk, 500 ml, Kesar" */
    public function label(): string
    {
        return implode(', ', array_filter([$this->productName, $this->sizeLabel, $this->detail]));
    }

    public function soldAtMrpOnly(): bool
    {
        return $this->priceRule === 'mrp_only';
    }
}
