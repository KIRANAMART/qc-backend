<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Products;

use App\Modules\Catalog\Application\Products\AnswerData;
use App\Modules\Catalog\Application\Products\LabelData;
use App\Modules\Catalog\Application\Products\PackSizeData;
use App\Modules\Catalog\Application\Products\ProductData;
use App\Modules\Catalog\Application\Products\ProductImageData;
use App\Modules\Catalog\Domain\Barcode;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\LabelRole;
use App\Modules\Catalog\Domain\Enums\PackUnit;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Shared rules of create and update (one form in the admin web, CAT-W2). Here: does each field look right? What needs
 * the database is in ProductRules, what an active product needs in ProductGaps.
 */
abstract class ProductRequest extends CatalogChangeRequest
{
    private const MAX_PACK_SIZES = 20;

    private const MAX_IMAGES = 8;

    private const MAX_ANSWERS = 50;

    /** @return 'sometimes'|'present' may an optional field be left out? */
    abstract protected function optional(): string;

    protected function prepareForValidation(): void
    {
        $this->squish('name');

        $packSizes = $this->input('pack_sizes');
        if (is_array($packSizes)) {
            foreach ($packSizes as $index => $packSize) {
                foreach (['sku', 'barcode'] as $code) {
                    if (is_array($packSize) && is_string($packSize[$code] ?? null)) {
                        // Scanners and copy-paste leave spaces.
                        $packSizes[$index][$code] = strtoupper((string) preg_replace('/\s+/', '', $packSize[$code]));
                    }
                }
            }
            $this->merge(['pack_sizes' => $packSizes]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $optional = $this->optional();

        return [
            // Unique together with the brand, ignoring case. Without the size: "Toned milk".
            'name' => ['bail', 'required', 'string', 'min:2', 'max:120'],
            'brand_id' => [$optional, 'nullable', 'ulid'],
            // "No brand" was picked.
            'unbranded' => [$optional, 'boolean', Rule::when($this->filled('brand_id'), 'declined')],
            // At the end of a branch, on level 2 or 3.
            'category_id' => ['required', 'ulid'],
            'tax_class_id' => [$optional, 'nullable', 'ulid'],
            'description' => [$optional, 'nullable', 'string', 'max:1000'],
            // Can't change after create.
            'sold_as' => ['required', Rule::enum(SoldAs::class)],
            // New: draft or active. A product that was on sale can't be a draft again.
            'status' => ['required', Rule::enum(ProductStatus::class)],
            // Medicines only: a pharmacist checked that no prescription is needed.
            'no_prescription_needed' => [$optional, 'boolean'],

            // As printed on the pack. Not for loose items.
            /** @var array{role?: LabelRole|null, maker?: string|null, care?: string|null, importer?: string|null, fssai?: string|null, ingredients?: string|null, nutrition?: string|null}|null */
            'label' => [$optional, 'nullable', 'array:role,maker,care,importer,fssai,ingredients,nutrition'],
            // Whose name and address is in "maker".
            'label.role' => ['sometimes', 'nullable', Rule::enum(LabelRole::class)],
            'label.maker' => ['sometimes', 'nullable', 'string', 'max:300'],
            'label.care' => ['sometimes', 'nullable', 'string', 'max:200'],
            'label.importer' => ['sometimes', 'nullable', 'string', 'max:300'],
            'label.fssai' => ['sometimes', 'nullable', 'string', 'regex:/\A\d{14}\z/'],
            'label.ingredients' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'label.nutrition' => ['sometimes', 'nullable', 'string', 'max:2000'],

            // In shop order. A saved one must stay in the list; hide it instead of removing it.
            'pack_sizes' => [$optional, 'list', 'max:'.self::MAX_PACK_SIZES],
            // Of a saved pack size; leave it out for a new one.
            'pack_sizes.*.id' => ['sometimes', 'nullable', 'ulid'],
            'pack_sizes.*.size' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999.999'],
            'pack_sizes.*.unit' => ['required', Rule::enum(PackUnit::class)],
            // Including GST. For loose items the highest price allowed.
            'pack_sizes.*.mrp_paise' => ['present', 'nullable', 'integer', 'between:1,9999999'],
            // Empty = made for you (PR-000482-1). Can't change after it was saved.
            'pack_sizes.*.sku' => ['sometimes', 'nullable', 'string', 'regex:/\A[A-Z0-9][A-Z0-9-]{2,31}\z/'],
            // The 8, 12, 13 or 14 digits under the barcode.
            'pack_sizes.*.barcode' => ['sometimes', 'nullable', 'string', $this->barcode()],
            'pack_sizes.*.status' => ['required', Rule::enum(CatalogStatus::class)],
            // Answers that can differ per pack size, like flavour.
            'pack_sizes.*.attributes' => ['sometimes', 'list', 'max:'.self::MAX_ANSWERS],
            'pack_sizes.*.attributes.*.attribute_id' => ['required', 'ulid'],
            /** @var string|float|bool|null */
            'pack_sizes.*.attributes.*.value' => ['present', $this->plainValue()],

            // Answers for the whole product. Errors are named by the code of the attribute, e.g. attributes.storage.
            'attributes' => [$optional, 'list', 'max:'.self::MAX_ANSWERS],
            'attributes.*.attribute_id' => ['required', 'ulid'],
            // The id of a choice, a number, yes/no or a text; null = no answer.
            /** @var string|float|bool|null */
            'attributes.*.value' => ['present', $this->plainValue()],

            // From the media library. The first one is the main image.
            'images' => [$optional, 'list', 'max:'.self::MAX_IMAGES],
            'images.*.image_id' => ['required', 'ulid', 'distinct:ignore_case'],
            // Place of a pack size in pack_sizes, from 0; null = shown for all.
            'images.*.pack_size_index' => ['sometimes', 'nullable', 'integer', 'min:0'],
            // Saved in the library. Empty = keep the saved one, or use the product name.
            'images.*.alt_text' => ['sometimes', 'nullable', 'string', 'max:125'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Enter 2 to 120 letters.',
            'unbranded.declined' => 'Pick a brand or "No brand", not both.',
            'category_id.*' => 'Pick a category.',
            'description.*' => 'Enter up to 1000 letters.',
            'sold_as.*' => 'Pick packed or loose.',
            'status.*' => 'Pick a status.',
            'label.fssai.*' => 'The FSSAI number has 14 digits.',
            'pack_sizes.max' => 'A product has up to '.self::MAX_PACK_SIZES.' pack sizes.',
            'pack_sizes.*.size.*' => 'Enter a size above 0, with up to 3 decimals.',
            'pack_sizes.*.unit.*' => 'Pick a unit.',
            'pack_sizes.*.mrp_paise.*' => 'Enter a price from 0.01 to 99,999.99.',
            'pack_sizes.*.sku.*' => 'Use capital letters, numbers and hyphens, 3 to 32.',
            'pack_sizes.*.status.*' => 'Pick Active or Hidden.',
            'images.max' => 'A product has up to '.self::MAX_IMAGES.' images.',
            'images.*.image_id.distinct' => 'This image is in the list twice.',
            'images.*.alt_text.*' => 'Enter up to 125 letters.',
        ];
    }

    public function productData(): ProductData
    {
        return new ProductData(
            name: (string) $this->validated('name'),
            brandId: self::id($this->validated('brand_id')),
            unbranded: (bool) $this->validated('unbranded'),
            categoryId: (string) self::id($this->validated('category_id')),
            taxClassId: self::id($this->validated('tax_class_id')),
            description: self::text($this->validated('description')),
            soldAs: SoldAs::from((string) $this->validated('sold_as')),
            status: $this->status(),
            noPrescriptionNeeded: (bool) $this->validated('no_prescription_needed'),
            label: $this->label(),
            packSizes: array_map($this->packSize(...), $this->rows('pack_sizes')),
            answers: self::answers($this->rows('attributes')),
            images: array_map(fn (array $image): ProductImageData => new ProductImageData(
                imageId: (string) self::id($image['image_id']),
                packSizeIndex: isset($image['pack_size_index']) ? (int) $image['pack_size_index'] : null,
                altText: self::text($image['alt_text'] ?? null),
            ), $this->rows('images')),
        );
    }

    protected function status(): ProductStatus
    {
        return ProductStatus::from((string) $this->validated('status'));
    }

    private function label(): LabelData
    {
        $label = $this->validated('label');
        $label = is_array($label) ? $label : [];

        return new LabelData(
            role: isset($label['role']) ? LabelRole::from((string) $label['role']) : null,
            maker: self::text($label['maker'] ?? null),
            care: self::text($label['care'] ?? null),
            importer: self::text($label['importer'] ?? null),
            fssai: self::text($label['fssai'] ?? null),
            ingredients: self::text($label['ingredients'] ?? null),
            nutrition: self::text($label['nutrition'] ?? null),
        );
    }

    /** @param  array<string, mixed>  $row */
    private function packSize(array $row): PackSizeData
    {
        return new PackSizeData(
            id: self::id($row['id'] ?? null),
            size: (float) $row['size'],
            unit: PackUnit::from((string) $row['unit']),
            mrpPaise: $row['mrp_paise'] === null ? null : (int) $row['mrp_paise'],
            sku: self::text($row['sku'] ?? null),
            barcode: self::text($row['barcode'] ?? null),
            status: CatalogStatus::from((string) $row['status']),
            answers: self::answers(array_values($row['attributes'] ?? [])),
        );
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<AnswerData>
     */
    private static function answers(array $rows): array
    {
        return array_map(fn (array $row): AnswerData => new AnswerData((string) self::id($row['attribute_id']), $row['value'] === '' ? null : $row['value']), $rows);
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $field): array
    {
        $rows = $this->validated($field);

        return is_array($rows) ? array_values($rows) : [];
    }

    private static function id(mixed $id): ?string
    {
        return is_string($id) ? strtolower($id) : null;
    }

    private static function text(mixed $text): ?string
    {
        return is_string($text) && $text !== '' ? $text : null;
    }

    private function barcode(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && ! Barcode::isValid($value)) {
                $fail(preg_match('/\A(?:\d{8}|\d{12,14})\z/', $value) === 1
                    ? 'The last digit does not fit. Check the number again.'
                    : 'Enter the 8, 12, 13 or 14 digits under the barcode.');
            }
        };
    }

    /** What fits the attribute is checked in AnswerRules. */
    private function plainValue(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value !== null && ! is_scalar($value)) {
                $fail('Send a text, a number, true or false.');
            }
        };
    }
}
