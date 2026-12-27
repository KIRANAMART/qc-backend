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
    /** @return array{id: string, name: string, slug: string, children: AnonymousResourceCollection<CustomerCategoryResource>} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'slug' => $this->resource->slug,
            'children' => self::collection($this->resource->children),
        ];
    }
}
