<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Brands;

use App\Modules\Catalog\Application\Brands\BrandData;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\PriceRule;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Illuminate\Validation\Rule;

/** Shared rules of create and update (one form in the admin web, CAT-W1). */
abstract class BrandRequest extends CatalogChangeRequest
{
    protected function prepareForValidation(): void
    {
        $this->squish('name');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Unique, ignoring case, spaces and dots.
            'name' => ['bail', 'required', 'string', 'min:2', 'max:60', 'regex:'.self::NAME],
            'price_rule' => ['required', Rule::enum(PriceRule::class)],
            // Whole percent, only with price_rule max_discount.
            'max_discount_percent' => ['nullable', 'required_if:price_rule,max_discount', 'prohibited_unless:price_rule,max_discount', 'integer', 'between:1,90'],
            // The brand owner is confirmed.
            'registered' => ['required', 'boolean'],
            'status' => ['required', Rule::enum(CatalogStatus::class)],
            // The logo: an image of the media library, 512 x 512 px or more. null = none; not sent = keep it.
            'image_id' => ['sometimes', 'nullable', 'ulid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Enter 2 to 60 letters.',
            'price_rule.*' => 'Pick a selling price rule.',
            'max_discount_percent.prohibited_unless' => 'Only the rule "Discount up to a limit" has a highest discount.',
            'max_discount_percent.*' => 'Enter 1 to 90.',
            'registered.*' => 'Say if the brand is registered.',
            'status.*' => 'Pick Active or Hidden.',
            'image_id.*' => 'Pick an image of the media library.',
        ];
    }

    protected function savedImageId(): ?string
    {
        return null;
    }

    public function brandData(): BrandData
    {
        $percent = $this->validated('max_discount_percent');

        return new BrandData(
            name: (string) $this->validated('name'),
            priceRule: PriceRule::from((string) $this->validated('price_rule')),
            maxDiscountPercent: $percent === null ? null : (int) $percent,
            registered: $this->boolean('registered'),
            status: CatalogStatus::from((string) $this->validated('status')),
            imageId: $this->pickedImage($this->savedImageId()),
        );
    }
}
