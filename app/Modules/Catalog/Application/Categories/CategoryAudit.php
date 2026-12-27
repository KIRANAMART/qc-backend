<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Application\Shared\CatalogAudit;
use App\Modules\Catalog\Domain\Models\Category;

final class CategoryAudit
{
    public function __construct(private readonly CatalogAudit $audit) {}

    /** @return array<string, mixed> the audited fields as plain values */
    public static function snapshot(CategoryTree $tree, Category $category): array
    {
        return [
            'name' => $category->name,
            'parent' => $tree->find($category->parent_id)?->name,
            'parent_id' => $category->parent_id,
            'product_group' => $category->product_group?->value,
            'food' => $category->food,
            'slug' => $category->slug,
            'status' => $category->status->value,
            'image_id' => $category->image_id,
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, string $id, array $before = [], array $after = []): void
    {
        $this->audit->record($action, 'category', $id, $before, $after);
    }
}
