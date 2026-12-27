<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\FileJobs\Csv;
use App\Modules\Catalog\Application\FileJobs\ProductColumns;
use App\Modules\Catalog\Application\Products\LoadProductContext;

/** GET /admin/v1/catalog/imports/template: every column of today, with example lines that an import skips. */
final class ImportTemplate
{
    /** Lines whose name starts with this are skipped. */
    public const EXAMPLE = 'EXAMPLE ';

    private const LINES = [
        ['name' => 'EXAMPLE Toned milk', 'brand' => 'Your brand', 'category' => 'Dairy > Milk', 'sold_as' => 'packed', 'status' => 'active', 'tax_class' => 'Name from Tax and HSN',
            'description' => 'One line per pack size. Lines with the same name and brand are one product.', 'food_type' => 'Veg', 'storage' => 'Chilled', 'shelf_life_days' => '2',
            'country_of_origin' => 'India', 'maker_role' => 'manufacturer', 'maker' => 'Name and address on the label', 'customer_care' => 'care@example.com', 'fssai' => '10012011000123',
            'ingredients' => 'Milk', 'image_files' => 'milk-front.jpg; milk-back.jpg', 'size' => '500', 'unit' => 'ml', 'mrp' => '28.00'],
        ['name' => 'EXAMPLE Toned milk', 'brand' => 'Your brand', 'size' => '1', 'unit' => 'l', 'mrp' => '54.00'],
        ['name' => 'EXAMPLE Onion', 'brand' => 'No brand', 'category' => 'Vegetables > Everyday', 'sold_as' => 'loose', 'status' => 'draft', 'size' => '1', 'unit' => 'kg', 'mrp' => '45'],
    ];

    public function __construct(private readonly LoadProductContext $context) {}

    public function __invoke(): string
    {
        $columns = ProductColumns::of(($this->context)())->all;

        return Csv::write([$columns, ...array_map(fn (array $cells): array => array_map(fn (string $column): string => $cells[$column] ?? '', $columns), self::LINES)]);
    }
}
