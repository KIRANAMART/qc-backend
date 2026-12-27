<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Vendor\ProductRequests;

use App\Modules\Catalog\Application\VendorRequests\PickedPhoto;
use App\Modules\Catalog\Application\VendorRequests\RequestData;
use App\Modules\Catalog\Application\VendorRequests\WantedSize;
use App\Modules\Catalog\Domain\Barcode;
use App\Modules\Catalog\Domain\Enums\PackUnit;
use App\Modules\Catalog\Domain\Enums\RequestPhotoKind;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The form of a new request. Here: does each field look right? What needs the database is in RequestRules. */
class ProductRequestRequest extends FormRequest
{
    public const MAX_SIZES = 20;

    public const MAX_PHOTOS = 6;

    protected function prepareForValidation(): void
    {
        foreach (['name', 'brand_name'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => Str::squish((string) $this->input($field))]);
            }
        }
        $sizes = $this->input('sizes');
        if (is_array($sizes)) {
            foreach ($sizes as $index => $size) {
                if (is_array($size) && is_string($size['barcode'] ?? null)) {
                    // Scanners and copy-paste leave spaces.
                    $sizes[$index]['barcode'] = (string) preg_replace('/\s+/', '', $size['barcode']);
                }
            }
            $this->merge(['sizes' => $sizes]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Without brand and size: "Filter coffee".
            'name' => ['required', 'string', 'min:3', 'max:120'],
            // As on the pack; it may be new to us. Leave it out with "No brand".
            'brand_name' => ['nullable', 'required_unless:unbranded,true', 'string', 'max:60', Rule::when($this->boolean('unbranded'), 'prohibited')],
            // "No brand" was picked. Default: false.
            'unbranded' => ['sometimes', 'boolean'],
            // One with holds_products from GET /vendor/v1/catalog/categories.
            'category_id' => ['required', 'ulid'],
            'sold_as' => ['required', Rule::enum(SoldAs::class)],
            // Required for medicines: the vendor confirms it. Our staff check it again.
            'no_prescription_needed' => ['sometimes', 'boolean'],
            // Codes from GET /vendor/v1/catalog/request-options. Required for food, else left out.
            'food_type' => ['sometimes', 'nullable', 'string', 'max:20'],
            // Required.
            'storage' => ['sometimes', 'nullable', 'string', 'max:20'],
            // Days. Required for food, else left out.
            'shelf_life' => ['sometimes', 'nullable', 'integer', 'min:1'],
            // Required.
            'country_of_origin' => ['sometimes', 'nullable', 'string', 'max:2'],

            // As printed on the pack; all optional. Not for loose items.
            /** @var array{maker?: string|null, care?: string|null, fssai?: string|null, ingredients?: string|null}|null */
            'label' => ['sometimes', 'nullable', 'array:maker,care,fssai,ingredients'],
            'label.maker' => ['sometimes', 'nullable', 'string', 'max:300'],
            'label.care' => ['sometimes', 'nullable', 'string', 'max:200'],
            // 14 digits, of the maker.
            'label.fssai' => ['sometimes', 'nullable', 'string', 'regex:/\A\d{14}\z/'],
            'label.ingredients' => ['sometimes', 'nullable', 'string', 'max:2000'],

            'sizes' => ['required', 'list', 'max:'.self::MAX_SIZES],
            'sizes.*.size' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999.999'],
            'sizes.*.unit' => ['required', Rule::enum(PackUnit::class)],
            // As printed, with GST. For loose items the usual price.
            'sizes.*.mrp_paise' => ['required', 'integer', 'between:1,9999999'],
            // The 8, 12, 13 or 14 digits under the barcode.
            'sizes.*.barcode' => ['sometimes', 'nullable', 'string', $this->barcode()],

            // The first one is the main photo. One front; packed products also need one back, with the label.
            'photos' => ['required', 'list', 'max:'.self::MAX_PHOTOS],
            'photos.*.kind' => ['required', Rule::enum(RequestPhotoKind::class)],
            // From POST /vendor/v1/catalog/product-requests/uploads, after complete.
            'photos.*.upload_id' => ['required', 'ulid', 'distinct:ignore_case'],

            // Where you want to sell it. Leave it out when your stock is in our dark stores.
            'location_ids' => ['sometimes', 'list', 'max:50'],
            'location_ids.*' => ['required', 'ulid'],
            // For our staff.
            'vendor_note' => ['sometimes', 'nullable', 'string', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Enter 3 to 120 letters.',
            'brand_name.prohibited' => 'Enter a brand or pick "No brand", not both.',
            'brand_name.max' => 'Enter up to 60 letters.',
            'brand_name.*' => 'Enter the brand, or pick "No brand".',
            'category_id.*' => 'Pick a category.',
            'sold_as.*' => 'Pick packed or loose.',
            'shelf_life.*' => 'Enter a whole number of days.',
            'label.fssai.*' => 'The FSSAI number has 14 digits.',
            'sizes.required' => 'Add at least one size.',
            'sizes.max' => 'Up to '.self::MAX_SIZES.' sizes.',
            'sizes.*.size.*' => 'Enter a size above 0, with up to 3 decimals.',
            'sizes.*.unit.*' => 'Pick a unit.',
            'sizes.*.mrp_paise.*' => 'Enter the MRP, from 0.01 to 99,999.99.',
            'photos.required' => 'Add a photo of the front.',
            'photos.max' => 'Up to '.self::MAX_PHOTOS.' photos.',
            'photos.*.kind.*' => 'Say if it is the front, the back or another side.',
            'photos.*.upload_id.distinct' => 'This photo is in the list twice.',
            'photos.*.*' => 'Upload this photo again.',
            'location_ids.*' => 'Pick at least one location.',
            'vendor_note.*' => 'Enter up to 300 letters.',
        ];
    }

    public function requestData(): RequestData
    {
        $label = (array) $this->validated('label');
        $shelfLife = $this->validated('shelf_life');
        /** @var non-empty-list<array{size: int|float|string, unit: string, mrp_paise: int|string, barcode?: string|null}> $sizes */
        $sizes = $this->validated('sizes');
        /** @var non-empty-list<array{kind: string, upload_id?: string|null, photo_id?: string|null}> $photos */
        $photos = $this->validated('photos');

        return new RequestData(
            name: (string) $this->validated('name'),
            brandName: self::text($this->validated('brand_name')),
            categoryId: strtolower((string) $this->validated('category_id')),
            soldAs: SoldAs::from((string) $this->validated('sold_as')),
            noPrescriptionNeeded: (bool) $this->validated('no_prescription_needed'),
            answers: [
                'food_type' => self::text($this->validated('food_type')),
                'storage' => self::text($this->validated('storage')),
                'shelf_life' => $shelfLife === null ? null : (int) $shelfLife,
                'country_of_origin' => self::text($this->validated('country_of_origin')),
            ],
            label: [
                'label_maker' => self::text($label['maker'] ?? null),
                'label_care' => self::text($label['care'] ?? null),
                'label_fssai' => self::text($label['fssai'] ?? null),
                'label_ingredients' => self::text($label['ingredients'] ?? null),
            ],
            sizes: array_map(fn (array $size): WantedSize => new WantedSize(
                (float) $size['size'], PackUnit::from($size['unit']), (int) $size['mrp_paise'], self::text($size['barcode'] ?? null)), $sizes),
            photos: array_map(fn (array $photo): PickedPhoto => new PickedPhoto(
                RequestPhotoKind::from($photo['kind']), self::id($photo['upload_id'] ?? null), self::id($photo['photo_id'] ?? null)), $photos),
            locationIds: array_values(array_unique(array_map(fn (mixed $id): string => strtolower((string) $id), (array) ($this->validated('location_ids') ?? [])))),
            note: self::text($this->validated('vendor_note')),
        );
    }

    private static function text(mixed $text): ?string
    {
        return is_string($text) && trim($text) !== '' ? trim($text) : null;
    }

    private static function id(mixed $id): ?string
    {
        return is_string($id) ? strtolower($id) : null;
    }

    private function barcode(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && ! Barcode::isValid($value)) {
                $fail(preg_match('/\A(?:\d{8}|\d{12,14})\z/', $value) === 1
                    ? 'Check the number, one digit is wrong.'
                    : 'Enter the 8, 12, 13 or 14 digits under the barcode.');
            }
        };
    }
}
