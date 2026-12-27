<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\Categories\CategoryView;
use App\Modules\Catalog\Domain\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A category as staff see it in Catalog > Categories.
 *
 * @property CategoryView $resource
 */
final class CategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $category = $this->resource->category;

        return [
            'id' => $category->id,
            'parent_id' => $category->parent_id,
            /** @var int 1 = main category, 3 = lowest. */
            'level' => count($this->resource->path),
            /** @var list<string> Names from the main category down to this one. */
            'path' => array_map(fn (Category $step): string => $step->name, $this->resource->path),
            'name' => $category->name,
            'slug' => $category->slug,
            // Below level 1 it is the one of the main category.
            'product_group' => $this->resource->group,
            /** @var bool Products inside are food, so the product form asks food type and shelf life. Follows the main category too. */
            'food' => $this->resource->food,
            'status' => $category->status,
            /** @var ImageSummaryResource|null */
            'image' => $this->resource->image === null ? null : new ImageSummaryResource($this->resource->image),
            /** @var bool False when this category or one above it is hidden. */
            'visible' => $this->resource->visible,
            /** @var int Products in it and in everything below it, all statuses. */
            'products' => $this->resource->products,
            /** @var int Categories below it, on all levels. */
            'sub_categories' => $this->resource->subCategories,
            /** @var string Send it as version when you reorder the sub-categories of this category. */
            'children_version' => $this->resource->childrenVersion,
            /** @var int Send it back when you update the category. */
            'version' => $category->version,
            /** @var string|null Staff member of the last change. */
            'updated_by' => $category->updated_by_name,
            'created_at' => $category->created_at->toIso8601String(),
            'updated_at' => $category->updated_at->toIso8601String(),
        ];
    }
}
