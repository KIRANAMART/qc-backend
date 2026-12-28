<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources\Vendor;

use App\Modules\Inventory\Application\Stock\ReservedPieces;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Who holds pieces of your product.
 *
 * @property ReservedPieces $resource
 */
final class VendorReservedResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** @var 'order'|'payment'|'adjustment'|'expired_batch' order = confirmed, not packed | payment = the customer is paying. */
            'kind' => $this->resource->kind,
            // Number of the order.
            'number' => $this->resource->refNumber,
            'pieces' => $this->resource->pieces,
            'since' => $this->resource->since->toIso8601String(),
        ];
    }
}
