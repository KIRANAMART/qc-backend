<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\Media\UploadLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property UploadLink $resource */
final class ImageUploadResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->uploadId,
            /** @var 'PUT' */
            'method' => 'PUT',
            /** @var string Send the file itself as the body, without our access token. */
            'url' => $this->resource->url,
            'headers' => ['Content-Type' => $this->resource->contentType],
            /** @var string 5 minutes from now. */
            'expires_at' => $this->resource->expiresAt->toIso8601String(),
        ];
    }
}
