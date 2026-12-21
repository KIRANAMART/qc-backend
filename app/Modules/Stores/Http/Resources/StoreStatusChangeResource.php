<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Resources;

use App\Modules\Stores\Domain\Models\StoreStatusChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One use of the open / close switch.
 *
 * @property StoreStatusChange $resource
 */
final class StoreStatusChangeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'status' => $this->resource->to_status,
            'reason' => $this->resource->reason,
            'note' => $this->resource->note,
            'changed_by' => $this->resource->changed_by_name,
            'changed_at' => $this->resource->changed_at->toIso8601String(),
        ];
    }
}
