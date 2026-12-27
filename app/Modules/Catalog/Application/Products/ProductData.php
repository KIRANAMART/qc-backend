<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Enums\SoldAs;

/** The checked fields of the shared create / edit form (CAT-W2). */
final readonly class ProductData
{
    /**
     * @param  bool  $unbranded  "No brand" was picked
     * @param  list<PackSizeData>  $packSizes  in shop order
     * @param  list<AnswerData>  $answers  attributes that belong to the product
     * @param  list<ProductImageData>  $images  the first one is the main image
     */
    public function __construct(
        public string $name,
        public ?string $brandId,
        public bool $unbranded,
        public string $categoryId,
        public ?string $taxClassId,
        public ?string $description,
        public SoldAs $soldAs,
        public ProductStatus $status,
        public bool $noPrescriptionNeeded,
        public LabelData $label,
        public array $packSizes,
        public array $answers,
        public array $images,
    ) {}

    /** @param  array<string, mixed>  $fields  constructor names => new values */
    public function with(array $fields): self
    {
        return new self(...[...get_object_vars($this), ...$fields]);
    }
}
