<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Categories;

use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;

final class ReorderCategoriesRequest extends CatalogChangeRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // The parent whose sub-categories you order; null = the main categories.
            'parent_id' => ['present', 'nullable', 'ulid'],
            // Every category of that branch, in the new order.
            'category_ids' => ['required', 'array', 'list', 'max:500'],
            'category_ids.*' => ['required', 'ulid', 'distinct:ignore_case'],
            // children_version of the parent, or meta.main_version; 409 CATEGORY_ORDER_CONFLICT when the branch changed since.
            'version' => ['required', 'string', 'max:64'],
        ];
    }

    public function parentId(): ?string
    {
        $id = $this->validated('parent_id');

        return is_string($id) ? strtolower($id) : null;
    }

    /** @return list<string> */
    public function categoryIds(): array
    {
        return array_values(array_map(strtolower(...), (array) $this->validated('category_ids')));
    }

    public function version(): string
    {
        return (string) $this->validated('version');
    }
}
