<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Application\Documents\UploadLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property UploadLink $resource */
final class UploadLinkResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->upload->id,
            /** @var 'PUT' */
            'method' => 'PUT',
            /** @var string Send the file itself as the body, without our access token. */
            'url' => $this->resource->url,
            'headers' => ['Content-Type' => $this->resource->contentType],
            /** @var string 5 minutes from now. */
            'expires_at' => $this->resource->upload->expires_at->toIso8601String(),
        ];
    }
}
