<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\Categories\CategoryNode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A category as customers see it.
 *
 * @property CategoryNode $resource
 */
final class CustomerCategoryResource extends JsonResource
{
    /** @return array{id: string, name: string, slug: string, image: array{alt_text: string, sizes: array{thumb: string, card: string, full: string}}|null, children: AnonymousResourceCollection<CustomerCategoryResource>} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'slug' => $this->resource->slug,
            /** Null when the category has no picture. */
            'image' => $this->resource->imageSizes === null ? null : [
                'alt_text' => $this->resource->image['alt_text'] ?? $this->resource->name,
                'sizes' => $this->resource->imageSizes,
            ],
            'children' => self::collection($this->resource->children),
        ];
    }
}
