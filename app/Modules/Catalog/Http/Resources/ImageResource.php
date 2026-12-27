<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\Media\ImageView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An image of the media library.
 *
 * @property ImageView $resource
 */
class ImageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $image = $this->resource->image;

        return [
            'id' => $image->id,
            'file_name' => $image->file_name,
            /** @var string|null What the picture shows, for blind customers and search engines. */
            'alt_text' => $image->alt_text,
            // processing: the shop sizes are being made. failed: the file could not be read.
            'status' => $image->status,
            /** @var int Pixels of the original, upright. */
            'width' => $image->width,
            'height' => $image->height,
            'size_bytes' => $image->size_bytes,
            'mime_type' => $image->mime_type,
            /** @var array{x: int, y: int, size: int, rotate: int}|null Square of the original that is shown; null = the whole picture on white. */
            'crop' => $image->crop,
            /** @var array{thumb: string, card: string, full: string}|null Square WebP of 160, 480 and 1200 px. The old ones stay while a new crop is made. Null until the first resize is done. */
            'sizes' => $this->resource->sizes,
            /** @var int Products, categories and brands that use it. */
            'uses' => $this->resource->uses,
            /** @var int Send it back when you change the image. */
            'version' => $image->version,
            'created_by' => $image->created_by_name,
            /** @var string|null Staff member of the last change. */
            'updated_by' => $image->updated_by_name,
            'created_at' => $image->created_at->toIso8601String(),
            'updated_at' => $image->updated_at->toIso8601String(),
        ];
    }
}
