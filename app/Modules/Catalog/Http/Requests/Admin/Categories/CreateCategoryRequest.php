<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Categories;

use App\Modules\Catalog\Application\Categories\CategoryData;

final class CreateCategoryRequest extends CategoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Web address: small letters, numbers and single hyphens. Unique in the whole tree, never changes.
            'slug' => ['bail', 'required', 'string', 'min:2', 'max:80', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...parent::messages(), 'slug.*' => 'Use small letters, numbers and hyphens, 2 to 80.'];
    }

    public function categoryData(): CategoryData
    {
        return new CategoryData(
            name: (string) $this->validated('name'),
            parentId: $this->parentId(),
            productGroup: $this->productGroup(),
            slug: (string) $this->validated('slug'),
            status: $this->status(),
            food: $this->food(),
            imageId: $this->pickedImage(null),
        );
    }
}
