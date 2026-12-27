<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Vendor;

use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Domain\Models\RequestPhotoUpload;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property RequestPhotoUpload $resource */
final class RequestPhotoUploadResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** @var string Send it as upload_id with the request. */
            'id' => $this->resource->id,
            'file_name' => $this->resource->file_name,
            /** @var int */
            'width' => $this->resource->width,
            /** @var int */
            'height' => $this->resource->height,
            /** @var string Ends after a few minutes. */
            'url' => app(ImageFiles::class)->privateUrl((string) $this->resource->storage_key),
        ];
    }
}
