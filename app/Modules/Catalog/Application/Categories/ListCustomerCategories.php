<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Image;
use Illuminate\Database\Eloquent\Collection;

/** GET /customer/v1/catalog/categories: active categories whose parents are active too, from the cache. */
final class ListCustomerCategories
{
    public function __construct(
        private readonly CustomerCategoryCache $cache,
        private readonly LoadCategoryTree $load,
        private readonly ImageFiles $files,
    ) {}

    /** @return list<CategoryNode> */
    public function __invoke(): array
    {
        $nodes = $this->cache->remember(function (): array {
            $tree = ($this->load)();
            $imageIds = array_filter(array_map(fn (Category $category): ?string => $category->image_id, $tree->inOrder()));

            return $this->nodes($tree, null, Image::query()->whereNotNull('rendered_revision')->findMany($imageIds)->keyBy('id'));
        });

        return array_map($this->withAddresses(...), $nodes);
    }

    /**
     * @param  Collection<string, Image>  $images
     * @return list<CategoryNode>
     */
    private function nodes(CategoryTree $tree, ?string $parentId, Collection $images): array
    {
        $visible = array_filter($tree->childrenOf($parentId), fn (Category $category): bool => $tree->isVisible($category));

        return array_values(array_map(function (Category $category) use ($tree, $images): CategoryNode {
            $image = $images->get($category->image_id ?? '');

            return new CategoryNode($category->id, $category->name, $category->slug, $this->nodes($tree, $category->id, $images),
                $image === null ? null : ['id' => $image->id, 'revision' => (int) $image->rendered_revision, 'alt_text' => $image->alt_text]);
        }, $visible));
    }

    private function withAddresses(CategoryNode $node): CategoryNode
    {
        return new CategoryNode($node->id, $node->name, $node->slug, array_map($this->withAddresses(...), $node->children), $node->image,
            $node->image === null ? null : $this->files->urls($node->image['id'], $node->image['revision']));
    }
}
