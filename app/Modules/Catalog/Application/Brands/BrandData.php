<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\PriceRule;

/** The checked fields of the shared create / edit form (CAT-W1). */
final readonly class BrandData
{
    public function __construct(
        public string $name,
        public PriceRule $priceRule,
        public ?int $maxDiscountPercent,
        public bool $registered,
        public CatalogStatus $status,
        public ?string $imageId = null,
    ) {}

    /** @return array{name: string, price_rule: PriceRule, max_discount_percent: int|null, status: CatalogStatus, image_id: string|null} */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'price_rule' => $this->priceRule,
            'max_discount_percent' => $this->maxDiscountPercent,
            'status' => $this->status,
            'image_id' => $this->imageId,
        ];
    }
}
