<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Application\Files\FileLink;
use App\Modules\Pricing\Domain\Models\PriceFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property array{file: PriceFile, upload: FileLink} $resource */
final class PriceUploadResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** @var string Of the price file. */
            'id' => $this->resource['file']->id,
            /** @var string PF-000031 */
            'number' => $this->resource['file']->displayNumber(),
            /** @var 'PUT' */
            'method' => 'PUT',
            /** @var string Send the file itself as the body, without our access token. */
            'url' => $this->resource['upload']->url,
            'headers' => ['Content-Type' => 'text/csv'],
            /** @var string 5 minutes from now. */
            'expires_at' => $this->resource['upload']->expiresAt->toIso8601String(),
        ];
    }
}
