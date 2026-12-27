<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Shop\HomeFeed;
use App\Modules\Catalog\Application\Shop\HomeRow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The home page.
 *
 * @property HomeFeed $resource
 */
final class HomeFeedResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'place' => new ShopPlaceResource($this->resource->place),
            /** @var list<MenuCategoryResource> Main categories in shop order. */
            'categories' => MenuCategoryResource::list($this->resource->categories),
            /** @var list<array{category: array{id: string, name: string, slug: string}|null, products: list<ShopProductResource>}> category null = best offers. Up to 6 rows of up to 12 products in stock. */
            'rows' => array_map(fn (HomeRow $row): array => [
                'category' => $row->category === null ? null : ['id' => $row->category->id, 'name' => $row->category->name, 'slug' => $row->category->slug],
                'products' => ShopProductResource::list($row->products),
            ], $this->resource->rows),
        ];
    }
}
