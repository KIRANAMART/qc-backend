<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Application\Files\FileLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A link to download a file.
 *
 * @property FileLink $resource
 */
final class PriceFileLinkResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'url' => $this->resource->url,
            'file_name' => $this->resource->fileName,
            /** @var string 5 minutes from now. */
            'expires_at' => $this->resource->expiresAt->toIso8601String(),
        ];
    }
}
