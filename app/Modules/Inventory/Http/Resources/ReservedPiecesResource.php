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
            /** @var 'order'|'payment'|'adjustment'|'expired_batch' order = confirmed, not packed | payment = the customer is paying | adjustment = it waits for an approval | expired_batch = past its last day to sell. */
            'kind' => $this->resource->kind,
            'id' => $this->resource->refId,
            // Of the order, AD-000214, or the number of the batch.
            'number' => $this->resource->refNumber,
            'pieces' => $this->resource->pieces,
            'since' => $this->resource->since->toIso8601String(),
        ];
    }
}
