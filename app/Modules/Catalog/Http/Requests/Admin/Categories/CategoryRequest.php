<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Categories;

use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use App\Modules\Partners\Contracts\ProductGroup;
use Illuminate\Validation\Rule;

/** Shared rules of create and update (one form in the admin web, CAT-W1). */
abstract class CategoryRequest extends CatalogChangeRequest
{
    protected function prepareForValidation(): void
    {
        $this->squish('name');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Unique under the same parent, ignoring case.
            'name' => ['bail', 'required', 'string', 'min:2', 'max:60', 'regex:'.self::NAME],
            // null = main category. Else a category on level 1 or 2 that holds no products.
            'parent_id' => ['present', 'nullable', 'ulid'],
            // Main categories only: which vendors may sell here. Leave it out below; it follows the main category.
            'product_group' => ['nullable', 'required_without:parent_id', 'prohibits:parent_id', Rule::enum(ProductGroup::class)],
            'status' => ['required', Rule::enum(CatalogStatus::class)],
            // Main categories only: is it food? Not sent = keep it; a new one is food, except medicines.
            'food' => ['sometimes', 'nullable', 'boolean', 'prohibits:parent_id', 'declined_if:product_group,'.ProductGroup::BasicMedicines->value],
            // An image of the media library, 512 x 512 px or more. null = none; not sent = keep it.
            'image_id' => ['sometimes', 'nullable', 'ulid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Enter 2 to 60 letters.',
            'parent_id.*' => 'Pick a parent category, or none for a main category.',
            'product_group.prohibits' => 'Only a main category has a product group. Sub-categories follow it.',
            'product_group.*' => 'Pick a product group.',
            'status.*' => 'Pick Active or Hidden.',
            'food.prohibits' => 'Only a main category says if it is food. Sub-categories follow it.',
            'food.declined_if' => 'Medicines are not food.',
            'food.*' => 'Say if it is food.',
            'image_id.*' => 'Pick an image of the media library.',
        ];
    }

    protected function parentId(): ?string
    {
        $id = $this->validated('parent_id');

        return is_string($id) ? strtolower($id) : null;
    }

    protected function productGroup(): ?ProductGroup
    {
        $group = $this->validated('product_group');

        return is_string($group) ? ProductGroup::from($group) : null;
    }

    protected function food(): ?bool
    {
        return $this->validated('food') === null ? null : $this->boolean('food');
    }

    protected function status(): CatalogStatus
    {
        return CatalogStatus::from((string) $this->validated('status'));
    }
}
