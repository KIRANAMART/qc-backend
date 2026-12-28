<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources\Vendor;

use App\Modules\Inventory\Application\StockFiles\FileLink;
use App\Modules\Inventory\Domain\Models\StockFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property array{file: StockFile, upload: FileLink} $resource */
final class StockUploadResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** @var string Of the stock file. */
            'id' => $this->resource['file']->id,
            /** @var string SF-000012 */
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
