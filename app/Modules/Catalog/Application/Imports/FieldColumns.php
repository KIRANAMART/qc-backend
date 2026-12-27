<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\FileJobs\ProductColumns;
use App\Modules\Catalog\Domain\Models\Attribute;

/** Where a field of the product form is in the file: pack_sizes.1.mrp_paise => pack size 1, column mrp. */
final class FieldColumns
{
    private const PACK_SIZE = ['mrp_paise' => 'mrp', 'status' => 'size_status', 'id' => 'sku'];

    private const PRODUCT = ['brand_id' => 'brand', 'unbranded' => 'brand', 'category_id' => 'category', 'tax_class_id' => 'tax_class',
        'pack_sizes' => 'size', 'images' => 'image_files', 'label' => 'maker', 'no_prescription_needed' => 'status'];

    /** @var array<string, string> code => column */
    private array $attributes;

    public function __construct(ProductColumns $columns)
    {
        $this->attributes = array_flip(array_map(fn (Attribute $attribute): string => $attribute->code, $columns->attributes));
    }

    /** @return array{0: int|null, 1: string} place of the pack size, column */
    public function find(string $field): array
    {
        $parts = explode('.', $field);
        $packSize = null;
        if ($parts[0] === 'pack_sizes' && isset($parts[1], $parts[2])) {
            $packSize = (int) $parts[1];
            $parts = array_slice($parts, 2);
            if ($parts[0] !== 'attributes') {
                return [$packSize, self::PACK_SIZE[$parts[0]] ?? $parts[0]];
            }
        }

        return [$packSize, match ($parts[0]) {
            'attributes' => $this->attributes[$parts[1] ?? ''] ?? '',
            'label' => ProductColumns::LABEL[$parts[1] ?? ''] ?? 'maker',
            default => self::PRODUCT[$parts[0]] ?? $parts[0],
        }];
    }
}
