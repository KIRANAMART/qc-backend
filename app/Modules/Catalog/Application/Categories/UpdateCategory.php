<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Application\Media\CheckPickedImage;
use App\Modules\Catalog\Application\PackSizes\TellPackSizeFollowers;
use App\Modules\Catalog\Application\Search\IndexProductsOf;
use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Enums\ImagePurpose;
use App\Modules\Catalog\Domain\Models\Category;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * PATCH /admin/v1/catalog/categories/{id}: the fields of the edit form. Another parent moves the category with
 * everything below it; it goes last there. The web address never changes.
 */
final class UpdateCategory
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly LoadCategoryTree $load,
        private readonly CategoryRules $rules,
        private readonly CheckPickedImage $image,
        private readonly SaveRecord $record,
        private readonly CategoryAudit $audit,
        private readonly IndexProductsOf $index,
        private readonly CustomerCategoryCache $cache,
        private readonly NumberCategories $number,
        private readonly TellPackSizeFollowers $followers,
    ) {}

    /** @param  int  $version  the version the editor loaded */
    public function __invoke(Category $category, CategoryData $data, int $version): Category
    {
        return $this->transaction->run(function () use ($category, $data, $version): Category {
            $tree = ($this->load)();
            $category = $tree->find($category->id) ?? throw (new ModelNotFoundException)->setModel(Category::class, [$category->id]);

            if ($category->version !== $version) {
                throw CatalogException::changedByOthers('category', $category);
            }

            $this->rules->check($tree, $data, $category);
            ($this->image)($data->imageId, $category->image_id, ImagePurpose::Category);

            $before = CategoryAudit::snapshot($tree, $category);
            $oldParentId = $category->parent_id;
            $category->fill($data->toArray($category));
            $after = CategoryAudit::snapshot($tree, $category);

            if ($after === $before) {
                return $category;
            }

            if ($category->parent_id !== $oldParentId) {
                $category->position = count($tree->childrenOf($category->parent_id)) + 1;
            }

            $this->record->save($category);

            if ($category->parent_id !== $oldParentId) {
                // Close the gap, so positions stay 1, 2, 3 and "last" is always the count + 1.
                ($this->number)(array_filter($tree->childrenOf($oldParentId), fn (Category $sibling): bool => $sibling->id !== $category->id));
            }

            if ($category->wasChanged('name')) {
                $this->index->category($category->id);
            }
            if ($category->parent_id !== $oldParentId) {
                // Other price rules may fit now.
                $this->followers->changedCategories($tree->idsBelow($category->id));
            }
            $this->audit->record('category.updated', $category->id, $before, $after);
            $this->cache->clearAfterCommit();

            return $category;
        });
    }
}
