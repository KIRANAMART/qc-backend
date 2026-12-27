<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Categories;

use App\Modules\Catalog\Application\Categories\CategoryData;
use App\Modules\Catalog\Domain\Models\Category;

final class UpdateCategoryRequest extends CategoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Optional and only the saved one: customers may have kept the link.
            'slug' => ['sometimes', 'string', $this->unchanged($this->category()->slug, 'The web address can\'t change after the category was created.')],
            // The version you loaded; 409 CATEGORY_VERSION_CONFLICT when someone changed the category since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function categoryData(): CategoryData
    {
        return new CategoryData(
            name: (string) $this->validated('name'),
            parentId: $this->parentId(),
            productGroup: $this->productGroup(),
            slug: $this->category()->slug,
            status: $this->status(),
            food: $this->food(),
            imageId: $this->pickedImage($this->category()->image_id),
        );
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    /** An empty one only while the OpenAPI file is generated: there is no route record then. */
    private function category(): Category
    {
        $category = $this->route('category');

        return $category instanceof Category ? $category : new Category(['slug' => '']);
    }
}
