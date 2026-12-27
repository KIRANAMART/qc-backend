<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Application\Media\CheckPickedImage;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Enums\ImagePurpose;
use App\Modules\Catalog\Domain\Models\Category;

/** POST /admin/v1/catalog/categories: the new category goes last under its parent. */
final class CreateCategory
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly LoadCategoryTree $load,
        private readonly CategoryRules $rules,
        private readonly CheckPickedImage $image,
        private readonly SaveRecord $record,
        private readonly CategoryAudit $audit,
        private readonly CustomerCategoryCache $cache,
    ) {}

    public function __invoke(CategoryData $data): Category
    {
        return $this->transaction->run(function () use ($data): Category {
            $tree = ($this->load)();
            $this->rules->check($tree, $data);
            ($this->image)($data->imageId, null, ImagePurpose::Category);

            $category = new Category($data->toArray());
            $category->position = count($tree->childrenOf($data->parentId)) + 1;
            $this->record->save($category);

            $this->audit->record('category.created', $category->id, after: CategoryAudit::snapshot($tree, $category));
            $this->cache->clearAfterCommit();

            return $category;
        });
    }
}
