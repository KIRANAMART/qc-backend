<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Stock\ReservedPieces;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Who holds reserved pieces.
 *
 * @property ReservedPieces $resource
 */
final class ReservedPiecesResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            // adjustment = it waits for an approval. Orders come later.
            'kind' => $this->resource->kind,
            'id' => $this->resource->refId,
            // AD-000214
            'number' => $this->resource->refNumber,
            'pieces' => $this->resource->pieces,
            'since' => $this->resource->since->toIso8601String(),
        ];
    }
}
