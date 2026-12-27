<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\Imports\StartedImport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property StartedImport $resource */
final class ImportUploadResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** @var string Of the import. */
            'id' => $this->resource->job->id,
            /** @var string IM-000031 */
            'number' => $this->resource->job->displayNumber(),
            /** @var 'PUT' */
            'method' => 'PUT',
            /** @var string Send the file itself as the body, without our access token. */
            'url' => $this->resource->upload->url,
            'headers' => ['Content-Type' => 'text/csv'],
            /** @var string 5 minutes from now. */
            'expires_at' => $this->resource->upload->expiresAt->toIso8601String(),
        ];
    }
}
