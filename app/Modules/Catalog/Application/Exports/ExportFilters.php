<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Exports;

use App\Modules\Catalog\Domain\Enums\ProductStatus;

/** Which products go into an export, and how much of them. */
final readonly class ExportFilters
{
    public function __construct(
        /** With everything below it. */
        public ?string $categoryId = null,
        public ?string $brandId = null,
        public ?ProductStatus $status = null,
        /** Only number, name, SKU, size and MRP, for price updates. */
        public bool $onlyPrices = false,
    ) {}

    /** @return array<string, string|null> */
    public function toArray(): array
    {
        return ['category_id' => $this->categoryId, 'brand_id' => $this->brandId, 'status' => $this->status?->value, 'columns' => $this->onlyPrices ? 'prices' : 'all'];
    }

    /** @param  array<string, mixed>  $saved */
    public static function fromArray(array $saved): self
    {
        $text = fn (string $field): ?string => is_string($saved[$field] ?? null) ? $saved[$field] : null;

        return new self($text('category_id'), $text('brand_id'), ProductStatus::tryFrom((string) $text('status')), $text('columns') === 'prices');
    }
}
