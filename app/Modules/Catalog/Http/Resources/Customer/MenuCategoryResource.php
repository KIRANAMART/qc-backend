<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Shop\MenuCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A category with something in stock here.
 *
 * @property MenuCategory $resource
 */
final class MenuCategoryResource extends JsonResource
{
    /**
     * @param  list<MenuCategory>  $categories
     * @return list<self>
     */
    public static function list(array $categories): array
    {
        return array_map(fn (MenuCategory $category): self => new self($category), $categories);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $category = $this->resource->category;

        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            /** @var ShopImageResource|null */
            'image' => ShopImageResource::orNull($this->resource->image, $category->name),
        ];
    }
}
