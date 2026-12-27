<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

/** One thing a product still needs before customers can buy it. */
final readonly class ProductGap
{
    /** @param  string  $field  field of the product form, e.g. tax_class_id, pack_sizes.0.mrp_paise or attributes.storage */
    public function __construct(
        public string $field,
        public string $message,
    ) {}

    /** @return array{field: string, message: string} */
    public function toArray(): array
    {
        return ['field' => $this->field, 'message' => $this->message];
    }
}
