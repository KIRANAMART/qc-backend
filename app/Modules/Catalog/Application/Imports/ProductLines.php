<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Application\Brands\FindBrandsByName;
use App\Modules\Catalog\Application\FileJobs\ProductCells;
use App\Modules\Catalog\Application\FileJobs\ProductColumns;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\LabelRole;
use App\Modules\Catalog\Domain\Enums\PackUnit;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;

/**
 * The lines of one product and the problems in them. An empty cell changes nothing, a cell that says the same as the
 * catalog changes nothing, and [empty] empties an optional field.
 */
final class ProductLines
{
    public const CLEAR = '[empty]';

    private const REQUIRED = ['name', 'brand', 'category', 'sold_as', 'status', 'size', 'unit', 'mrp', 'sku', 'size_status'];

    /** @var array<string, LineProblem> one per cell */
    private array $problems = [];

    /** @var array<int, int> place of a pack size in the form => its line */
    private array $lineOf = [];

    private readonly FieldColumns $fields;

    /** @param  list<array{line: int, cells: array<string, string>}>  $rows */
    public function __construct(
        private readonly array $rows,
        private readonly ImportCatalog $catalog,
        private readonly ?Product $product,
    ) {
        $this->fields = new FieldColumns($catalog->columns);
    }

    /** @return list<string> columns that change something */
    public function writeInto(DraftForm $form): array
    {
        $changed = [];
        $saved = $this->product === null ? [] : ProductCells::ofProduct($this->product, $this->catalog->context, $this->catalog->columns);
        foreach ($this->productCells() as $column => [$line, $cell]) {
            if ($cell !== ($saved[$column] ?? '') && $this->write($form, $line, $column, fn () => $this->writeProductCell($form, $column, $cell))) {
                $changed[$column] = true;
            }
        }
        if (isset($changed['category']) && is_string($form->fields['category_id'])) {
            $form->dropAnswersNotAskedIn($form->fields['category_id'], $this->catalog->context);
        }

        foreach ($this->rows as $row) {
            $changed += $this->writePackSize($form, $row['line'], array_filter(
                $row['cells'],
                fn (string $cell, string $column): bool => $cell !== '' && $this->catalog->columns->isOfPackSize($column),
                ARRAY_FILTER_USE_BOTH,
            ));
        }

        return array_map(strval(...), array_keys($changed));
    }

    public function problem(int $line, string $column, string $message): void
    {
        $this->problems["{$line}.{$column}"] ??= new LineProblem($line, $column, $this->cell($line, $column), $message);
    }

    /** An error of the product form, at the cell it comes from. */
    public function fieldProblem(string $field, string $message): void
    {
        [$packSize, $column] = $this->fields->find($field);
        $line = $packSize === null ? $this->firstLineWith($column) : ($this->lineOf[$packSize] ?? $this->rows[0]['line']);
        $this->problem($line, $column, $message);
    }

    public function formProblems(ProblemException $e): void
    {
        foreach ((array) ($e->extensions()['errors'] ?? []) as $error) {
            $this->fieldProblem((string) $error['field'], (string) $error['message']);
        }
        if ($this->problems === []) {
            $this->problem($this->rows[0]['line'], '', $e->getMessage());
        }
    }

    /** @return list<LineProblem> */
    public function problems(): array
    {
        return array_values($this->problems);
    }

    /**
     * What the lines say about the whole product. The first filled cell counts; another text further down is a mistake.
     *
     * @return array<string, array{0: int, 1: string}> column => line and cell
     */
    private function productCells(): array
    {
        $cells = [];
        foreach ($this->rows as $row) {
            foreach ($row['cells'] as $column => $cell) {
                if ($cell === '' || $column === 'product_number' || $this->catalog->columns->isOfPackSize($column)) {
                    continue;
                }
                $cells[$column] ??= [$row['line'], $cell];
                if (! $this->same($column, $cell, $cells[$column][1])) {
                    $this->problem($row['line'], $column, "Line {$cells[$column][0]} says something else for the same product. Write the same on every line, or leave it empty.");
                }
            }
        }

        // First, because it decides which attributes are asked.
        return array_intersect_key($cells, ['category' => true]) + $cells;
    }

    /** New products are put together by name and brand, whatever the capitals are. */
    private function same(string $column, string $one, string $other): bool
    {
        return match ($column) {
            'name' => mb_strtolower($one) === mb_strtolower($other),
            'brand' => FindBrandsByName::key($one) === FindBrandsByName::key($other),
            default => $one === $other,
        };
    }

    private function writeProductCell(DraftForm $form, string $column, string $cell): void
    {
        $empty = $this->isCleared($column, $cell);
        $labelField = array_search($column, ProductColumns::LABEL, true);

        if ($labelField !== false) {
            $form->label[$labelField] = match (true) {
                $empty => null,
                $labelField === 'role' => ReadCell::word($cell, LabelRole::class),
                default => $cell,
            };
        } elseif (isset($this->catalog->columns->attributes[$column])) {
            $attribute = $this->catalog->columns->attributes[$column];
            $this->mustBeAsked($form, $attribute->id, $attribute->name);
            $form->answers[$attribute->id] = $empty ? null : ReadCell::answer($attribute, $cell);
        } elseif ($column === 'brand') {
            $none = mb_strtolower($cell) === mb_strtolower(ProductCells::NO_BRAND);
            $form->fields['unbranded'] = $none;
            $form->fields['brand_id'] = $none ? null : $this->catalog->brandId($cell);
        } elseif ($column === 'image_files') {
            $form->useImages($empty ? [] : $this->catalog->imageIds($cell));
        } else {
            [$field, $value] = match ($column) {
                'category' => ['category_id', $this->catalog->categoryId($cell)],
                'tax_class' => ['tax_class_id', $empty ? null : $this->catalog->taxClassId($cell)],
                'sold_as' => [$column, ReadCell::word($cell, SoldAs::class)],
                'status' => [$column, ReadCell::word($cell, ProductStatus::class)],
                default => [$column, $empty ? null : $cell],
            };
            $form->fields[$field] = $value;
        }
    }

    /**
     * @param  array<string, string>  $cells  filled ones only
     * @return array<string, true> columns that change something
     */
    private function writePackSize(DraftForm $form, int $line, array $cells): array
    {
        if ($cells === []) {
            // Only about the product, for example a draft without pack sizes.
            return [];
        }
        $variant = $this->variantOf($cells, $line);
        if ($variant === false) {
            return [];
        }

        $index = $variant === null ? $form->addPackSize() : (int) array_search($variant->id, array_column($form->packSizes, 'id'), true);
        if (isset($this->lineOf[$index])) {
            $this->problem($line, 'sku', "This pack size is on line {$this->lineOf[$index]} already.");

            return [];
        }
        $this->lineOf[$index] = $line;

        $saved = $variant === null || $this->product === null ? [] : ProductCells::ofPackSize($this->product, $variant, $this->catalog->context, $this->catalog->columns);
        $changed = [];
        foreach ($cells as $column => $cell) {
            if ($cell !== ($saved[$column] ?? '') && $this->write($form, $line, $column, fn () => $this->writePackSizeCell($form, $index, $column, $cell))) {
                $changed[$column] = true;
            }
        }

        return $changed;
    }

    /**
     * The saved pack size of a line: by SKU, else by its size, else the only one there is.
     *
     * @param  array<string, string>  $cells
     * @return ProductVariant|false|null null = a new one; false = can't tell
     */
    private function variantOf(array $cells, int $line): ProductVariant|false|null
    {
        if ($this->product === null) {
            return null;
        }
        $variants = $this->product->variants;
        if (isset($cells['sku'])) {
            $bySku = $variants->firstWhere('sku', strtoupper($cells['sku']));
            if ($bySku !== null) {
                return $bySku;
            }
        }
        if (isset($cells['size'], $cells['unit'])) {
            $unit = PackUnit::tryFrom(mb_strtolower($cells['unit']));
            $same = ! is_numeric($cells['size']) || $unit === null ? collect() : $variants
                ->filter(fn (ProductVariant $variant): bool => $variant->unit->amount($variant->size) === $unit->amount((float) $cells['size']));
            if ($same->count() > 1) {
                $this->problem($line, 'sku', 'The product has this size more than once. Fill in the SKU.');

                return false;
            }

            return $same->first();
        }
        if (! isset($cells['sku']) && $variants->count() === 1) {
            return $variants->first();
        }
        $this->problem($line, isset($cells['sku']) ? 'sku' : 'size', isset($cells['sku'])
            ? 'The product has no pack size with this SKU. For a new one also fill in size and unit.'
            : 'Fill in the SKU, or size and unit, so we know which pack size it is.');

        return false;
    }

    private function writePackSizeCell(DraftForm $form, int $index, string $column, string $cell): void
    {
        $empty = $this->isCleared($column, $cell);
        if (isset($this->catalog->columns->attributes[$column])) {
            $attribute = $this->catalog->columns->attributes[$column];
            $this->mustBeAsked($form, $attribute->id, $attribute->name);
            $form->packSizes[$index]['answers'][$attribute->id] = $empty ? null : ReadCell::answer($attribute, $cell);

            return;
        }

        [$field, $value] = match ($column) {
            'size' => [$column, ReadCell::size($cell)],
            'unit' => [$column, ReadCell::word($cell, PackUnit::class)],
            'mrp' => ['mrp_paise', ReadCell::price($cell)],
            'size_status' => ['status', ReadCell::word($cell, CatalogStatus::class)],
            'barcode' => [$column, $empty ? null : ReadCell::barcode($cell)],
            'sku' => [$column, strtoupper((string) preg_replace('/\s+/', '', $cell))],
            default => [$column, $cell],
        };
        $form->packSizes[$index][$field] = $value;
    }

    private function mustBeAsked(DraftForm $form, string $attributeId, string $name): void
    {
        $categoryId = $form->fields['category_id'];
        // Without a category that is the problem to show.
        if (is_string($categoryId) && ! in_array($attributeId, array_column($this->catalog->context->askedIn($categoryId), 'id'), true)) {
            throw new CellProblem("{$name} is not asked in this category. Leave it empty.");
        }
    }

    private function isCleared(string $column, string $cell): bool
    {
        if (mb_strtolower($cell) !== self::CLEAR) {
            return false;
        }

        return in_array($column, self::REQUIRED, true) ? throw new CellProblem('This can\'t be empty.') : true;
    }

    /**
     * @param  callable(): void  $write
     * @return bool did it change the form?
     */
    private function write(DraftForm $form, int $line, string $column, callable $write): bool
    {
        try {
            $before = $form->state();
            $write();

            return $form->state() !== $before;
        } catch (CellProblem $e) {
            $this->problem($line, $column, $e->getMessage());

            return false;
        }
    }

    private function firstLineWith(string $column): int
    {
        foreach ($this->rows as $row) {
            if (($row['cells'][$column] ?? '') !== '') {
                return $row['line'];
            }
        }

        return $this->rows[0]['line'];
    }

    private function cell(int $line, string $column): string
    {
        foreach ($this->rows as $row) {
            if ($row['line'] === $line) {
                return mb_substr($row['cells'][$column] ?? '', 0, 200);
            }
        }

        return '';
    }
}
