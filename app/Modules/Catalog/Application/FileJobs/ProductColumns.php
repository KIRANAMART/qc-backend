<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

use App\Modules\Catalog\Application\Products\ProductContext;
use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Models\Attribute;

/** The columns of a product file. One line per pack size; what belongs to the whole product repeats on each line. */
final readonly class ProductColumns
{
    private const PRODUCT = ['product_number', 'name', 'brand', 'category', 'sold_as', 'status', 'tax_class', 'description'];

    /** Columns of the built in attributes: code => column. */
    private const BUILT_IN = ['food_type' => 'food_type', 'storage' => 'storage', 'shelf_life' => 'shelf_life_days', 'country_of_origin' => 'country_of_origin'];

    /** Field of the label => column. */
    public const LABEL = ['role' => 'maker_role', 'maker' => 'maker', 'care' => 'customer_care', 'importer' => 'importer',
        'fssai' => 'fssai', 'ingredients' => 'ingredients', 'nutrition' => 'nutrition'];

    private const PACK_SIZE = ['size', 'unit', 'mrp', 'sku', 'barcode', 'size_status'];

    /** Only what a price update needs. */
    public const PRICES = ['product_number', 'name', 'sku', 'size', 'unit', 'mrp', 'size_status'];

    /** Files with problems have these in front; an import skips them, so a corrected file can be sent as it is. */
    public const REPORT = ['line', 'problem'];

    /**
     * @param  list<string>  $all  in the order of the file
     * @param  array<string, Attribute>  $attributes  column => attribute
     * @param  list<string>  $packSize  columns that belong to one pack size
     */
    private function __construct(
        public array $all,
        public array $attributes,
        public array $packSize,
    ) {}

    public static function of(ProductContext $context): self
    {
        $attributes = [];
        $own = [];
        foreach ($context->attributes as $attribute) {
            if ($attribute->type === AttributeType::Measure || $attribute->status !== CatalogStatus::Active) {
                continue;
            }
            $column = self::attributeColumn($attribute);
            $attributes[$column] = $attribute;
            if (! $attribute->built_in) {
                $own[] = $column;
            }
        }

        return new self(
            [...self::PRODUCT, ...array_values(self::BUILT_IN), ...array_values(self::LABEL), 'image_files', ...self::PACK_SIZE, ...$own],
            $attributes,
            [...self::PACK_SIZE, ...array_keys(array_filter($attributes, fn (Attribute $attribute): bool => $attribute->belongs_to === AttributeOwner::PackSize))],
        );
    }

    public static function attributeColumn(Attribute $attribute): string
    {
        return $attribute->built_in ? (self::BUILT_IN[$attribute->code] ?? $attribute->code) : "attr_{$attribute->code}";
    }

    public function isOfPackSize(string $column): bool
    {
        return in_array($column, $this->packSize, true);
    }
}
