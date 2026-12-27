<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\Media\ImageSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An image where it is used.
 *
 * @property ImageSummary $resource
 */
final class ImageSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'file_name' => $this->resource->fileName,
            'alt_text' => $this->resource->altText,
            'status' => $this->resource->status,
            /** @var array{thumb: string, card: string, full: string}|null Square WebP of 160, 480 and 1200 px. Null until the first resize is done. */
            'sizes' => $this->resource->sizes,
        ];
    }
}
