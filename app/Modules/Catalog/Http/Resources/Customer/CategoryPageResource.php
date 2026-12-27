<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Shop\CategoryPage;
use App\Modules\Catalog\Domain\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Everything around the products of a category page.
 *
 * @property CategoryPage $resource
 */
final class CategoryPageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $page = $this->resource;

        return [
            'place' => new ShopPlaceResource($page->place),
            'category' => [
                'id' => $page->category->id,
                'name' => $page->category->name,
                'slug' => $page->category->slug,
                /** @var list<array{name: string, slug: string}> From the main category down to this one. */
                'path' => array_map(fn (Category $step): array => ['name' => $step->name, 'slug' => $step->slug], $page->path),
                /** @var int Products without filters, sold out ones too. 0 = tell search engines not to list the page. */
                'products' => $page->allProducts,
            ],
            /** @var list<MenuCategoryResource> The list on the left: level 2 of the main category. */
            'sub_categories' => MenuCategoryResource::list($page->subCategories),
            /** @var list<MenuCategoryResource> The chips: level 3 below the open level 2. */
            'third_level' => MenuCategoryResource::list($page->thirdLevel),
            'filters' => new FilterMenuResource($page->filters),
        ];
    }
}
